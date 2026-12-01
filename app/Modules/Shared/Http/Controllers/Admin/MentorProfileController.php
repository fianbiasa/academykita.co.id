<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Http\Controllers\Admin;

use App\Modules\Platform\Contracts\ActivityRecorder;
use App\Modules\Platform\Contracts\MediaStorage;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\MentorProfile;
use App\Modules\Shared\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Profil pengajar: yang tampil di halaman publik, dan lisensi asesornya.
 *
 * Sebelum ini `mentor_profiles` tidak punya jalur tulis sama sekali —
 * tidak di area kerja, tidak di halaman mentor sendiri. Akibatnya dua
 * hal yang sama-sama tidak bergejala: halaman /pengajar selalu kosong
 * karena menuntut `is_published`, dan `is_assessor` tidak pernah dapat
 * bernilai benar sehingga **tidak seorang pun dapat menetapkan hasil
 * asesmen Kompeten**. Sertifikat jenis Kompetensi karenanya mustahil
 * terbit, tanpa satu pun pesan galat yang menjelaskan sebabnya.
 */
class MentorProfileController
{
    /**
     * Folder foto pengajar.
     *
     * Terpisah dari gambar lain di disk publik supaya pembersih berkas
     * yatim milik editor — yang menyapu gambar yang tidak dirujuk isi
     * mana pun — tidak pernah bersinggungan dengannya. Foto pengajar
     * dirujuk kolom basis data, bukan badan HTML.
     */
    private const FOLDER_FOTO = 'pengajar/foto';

    public function __construct(
        private readonly ActivityRecorder $audit,
        private readonly MediaStorage $media,
    ) {}

    public function index(Request $request): Response
    {
        return inertia('admin/mentors/index', [
            'mentors' => User::query()
                ->where('role', UserRole::Mentor->value)
                ->when($request->string('cari')->toString(), fn ($q, $term) => $q->where(
                    fn ($w) => $w->where('name', 'like', cari_like($term))
                        ->orWhere('email', 'like', cari_like($term)),
                ))
                ->with('mentorProfile')
                ->orderBy('name')
                ->get()
                ->map(fn (User $mentor): array => [
                    'id' => $mentor->id,
                    'name' => $mentor->name,
                    'email' => $mentor->email,
                    'avatarPath' => $mentor->avatar_path,
                    'isActive' => $mentor->is_active,
                    'hasProfile' => $mentor->mentorProfile !== null,
                    'headline' => $mentor->mentorProfile?->headline,
                    'isAssessor' => (bool) $mentor->mentorProfile?->is_assessor,
                    'isPublished' => (bool) $mentor->mentorProfile?->is_published,
                ])
                ->all(),
            'filters' => ['cari' => $request->string('cari')->toString()],
        ]);
    }

    public function edit(User $user): Response
    {
        abort_unless($user->role === UserRole::Mentor, 404);

        $profile = $user->mentorProfile;

        return inertia('admin/mentors/form', [
            'mentor' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatarPath' => $user->avatar_path,
            ],
            'profile' => $profile === null ? null : [
                'academic_title' => $profile->academic_title,
                'headline' => $profile->headline,
                'bio' => $profile->bio,
                'expertise' => $profile->expertise ?? [],
                'certifications' => $profile->certifications ?? [],
                'is_assessor' => $profile->is_assessor,
                'assessor_license_number' => $profile->assessor_license_number,
                'linkedin_url' => $profile->linkedin_url,
                'is_published' => $profile->is_published,
            ],
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === UserRole::Mentor, 404);

        $validated = $request->validate([
            'academic_title' => ['nullable', 'string', 'max:50'],
            /*
             * Wajib begitu profilnya diterbitkan. Kartu di halaman
             * /pengajar hanya memuat nama, gelar, dan satu baris ini;
             * tanpanya yang tampil adalah kartu setengah kosong yang
             * tidak memberi tahu pengunjung siapa orang ini.
             */
            'headline' => ['nullable', 'string', 'max:180', 'required_if:is_published,1'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'expertise' => ['nullable', 'array', 'max:20'],
            'expertise.*' => ['nullable', 'string', 'max:80'],
            'certifications' => ['nullable', 'array', 'max:20'],
            'certifications.*.name' => ['nullable', 'string', 'max:150'],
            'certifications.*.issuer' => ['nullable', 'string', 'max:150'],
            'certifications.*.number' => ['nullable', 'string', 'max:80'],
            'certifications.*.year' => ['nullable', 'integer', 'min:1950', 'max:'.(((int) date('Y')) + 1)],
            'is_assessor' => ['boolean'],
            /*
             * Lisensi tanpa nomornya tidak dapat diperiksa siapa pun.
             * Tanda ini membuka hak menetapkan Kompeten — yang menjadi
             * dasar terbitnya sertifikat kompetensi — jadi nomornya
             * bukan pelengkap, melainkan bukti yang harus dapat diadu
             * dengan pangkalan data BNSP bila suatu saat dipersoalkan.
             */
            'assessor_license_number' => ['nullable', 'string', 'max:80', 'required_if:is_assessor,1'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'is_published' => ['boolean'],
            /*
             * Foto pengajar. Bukan sekadar hiasan: halaman /pengajar
             * adalah salah satu bukti kredibilitas yang dibaca calon
             * peserta korporat sebelum memutuskan, dan deretan inisial
             * abu-abu membacanya sebagai lembaga yang belum lengkap.
             */
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto' => ['boolean'],
        ], [
            /*
             * Pesan bawaan Laravel menyusun kalimatnya dari nama kolom:
             * "Kolom headline wajib diisi bila is published bernilai 1".
             * Yang dibaca Owner adalah nama kolom basis data dan sebuah
             * angka, bukan tanda yang baru saja dicentangnya.
             */
            'headline.required_if' => 'Headline wajib diisi bila profilnya diterbitkan.',
            'assessor_license_number.required_if' => 'Nomor lisensi wajib diisi bila ditandai sebagai asesor berlisensi.',
        ], [
            'academic_title' => 'gelar',
            'headline' => 'headline',
            'bio' => 'biografi',
            'expertise' => 'bidang keahlian',
            'assessor_license_number' => 'nomor lisensi asesor',
            'linkedin_url' => 'tautan LinkedIn',
            'foto' => 'foto pengajar',
        ]);

        $this->simpanFoto($request, $user);

        $sebelumnya = $user->mentorProfile;
        $asesorSebelumnya = (bool) $sebelumnya?->is_assessor;

        $profile = MentorProfile::updateOrCreate(
            ['user_id' => $user->getKey()],
            [
                'academic_title' => $validated['academic_title'] ?? null,
                'headline' => $validated['headline'] ?? null,
                'bio' => $validated['bio'] ?? null,
                'expertise' => $this->keahlian($validated['expertise'] ?? []),
                'certifications' => $this->sertifikasi($validated['certifications'] ?? []),
                'is_assessor' => $request->boolean('is_assessor'),
                'assessor_license_number' => $request->boolean('is_assessor')
                    ? ($validated['assessor_license_number'] ?? null)
                    : null,
                'linkedin_url' => $validated['linkedin_url'] ?? null,
                'is_published' => $request->boolean('is_published'),
            ],
        );

        /*
         * Hanya perubahan tanda asesor yang dicatat, bukan setiap
         * penyuntingan profil. Mengubah biografi tidak berakibat apa
         * pun; menyalakan tanda asesor memberi seseorang hak menetapkan
         * Kompeten, dan itulah yang perlu dapat ditelusuri kelak.
         */
        if ($asesorSebelumnya !== $profile->is_assessor) {
            $this->audit->record(
                action: $profile->is_assessor ? 'mentor.assessor_granted' : 'mentor.assessor_revoked',
                subject: $user,
                description: $profile->is_assessor
                    ? "{$user->name} ditandai sebagai asesor berlisensi."
                    : "Tanda asesor pada {$user->name} dicabut.",
                properties: [
                    'email' => $user->email,
                    'nomor_lisensi' => $profile->assessor_license_number,
                ],
            );
        }

        return back()->with('success', 'Profil pengajar tersimpan.');
    }

    /**
     * Menyimpan, mengganti, atau menghapus foto pengajar.
     *
     * Berkas lama dibuang setiap kali yang baru masuk. Tanpa itu, disk
     * publik menumpuk foto yang tidak dirujuk siapa pun dan tidak ada
     * yang pernah menghapusnya — pembersih gambar yatim hanya menyisir
     * gambar yang disisipkan editor, bukan kolom basis data.
     */
    private function simpanFoto(Request $request, User $user): void
    {
        if ($request->hasFile('foto')) {
            $user->update([
                'avatar_path' => $this->media->replace(
                    $user->avatar_path,
                    $request->file('foto'),
                    self::FOLDER_FOTO,
                ),
            ]);

            return;
        }

        /*
         * `return` di atas yang penting, bukan urutannya.
         *
         * Mencentang "hapus" sambil memilih berkas baru adalah maksud
         * mengganti — unggahannya sudah menangani pembuangan yang lama.
         * Membiarkan blok ini ikut berjalan setelahnya berarti
         * `$user->avatar_path` yang dibaca adalah jalur foto yang BARU
         * saja tersimpan, dan yang terhapus justru berkas itu: pengajar
         * kehilangan fotonya pada permintaan yang justru dimaksudkan
         * menggantinya.
         */
        if ($request->boolean('hapus_foto') && $user->avatar_path !== null) {
            $this->media->delete($user->avatar_path);
            $user->update(['avatar_path' => null]);
        }
    }

    /**
     * Baris keahlian yang kosong dibuang.
     *
     * Middleware `ConvertEmptyStringsToNull` sudah mengubah kolom kosong
     * menjadi null sebelum sampai ke sini, jadi yang disaring adalah
     * null — bukan string kosong.
     *
     * @param  array<int, string|null>  $baris
     * @return list<string>
     */
    private function keahlian(array $baris): array
    {
        return array_values(array_filter(
            array_map(static fn (?string $isi): string => trim((string) $isi), $baris),
            static fn (string $isi): bool => $isi !== '',
        ));
    }

    /**
     * Baris sertifikasi tanpa nama dibuang seluruhnya.
     *
     * Penerbit dan nomor tanpa nama sertifikatnya tidak berarti apa pun
     * di halaman publik, dan baris setengah terisi lebih membingungkan
     * daripada baris yang tidak ada.
     *
     * @param  array<int, array<string, mixed>>  $baris
     * @return list<array{name: string, issuer: ?string, number: ?string, year: ?int}>
     */
    private function sertifikasi(array $baris): array
    {
        $bersih = [];

        foreach ($baris as $satu) {
            $nama = trim((string) ($satu['name'] ?? ''));

            if ($nama === '') {
                continue;
            }

            /*
             * Tahun dibaca lewat teks() lebih dulu. Tanpa itu, kolom
             * tahun yang dikosongkan menjadi (int) '' — yakni 0 — dan
             * yang tercetak di halaman publik adalah "tahun 0".
             */
            $tahun = $this->teks($satu['year'] ?? null);

            $bersih[] = [
                'name' => $nama,
                'issuer' => $this->teks($satu['issuer'] ?? null),
                'number' => $this->teks($satu['number'] ?? null),
                'year' => $tahun === null ? null : (int) $tahun,
            ];
        }

        return $bersih;
    }

    private function teks(mixed $nilai): ?string
    {
        $teks = trim((string) ($nilai ?? ''));

        return $teks === '' ? null : $teks;
    }
}
