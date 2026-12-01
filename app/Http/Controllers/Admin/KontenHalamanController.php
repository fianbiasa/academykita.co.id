<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Admin;

use App\Modules\Platform\Contracts\MediaStorage;
use App\Modules\Platform\Contracts\SettingStore;
use App\Support\KontenHalaman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Menyunting teks halaman publik dari area kerja.
 *
 * Satu halaman admin untuk seluruh halaman publik: daftar kolomnya
 * datang dari App\Support\KontenHalaman, bukan ditulis di sini.
 * Menambah "Tentang Kami" kelak cukup menambah satu entri di registry
 * itu — berkas ini maupun komponennya tidak perlu disentuh.
 *
 * Tinggal di composition root bersama registry-nya: teksnya milik
 * halaman publik yang juga tinggal di composition root, sementara
 * penyimpanannya milik Platform.
 */
class KontenHalamanController
{
    private const FOLDER_GAMBAR = 'konten-halaman';

    public function __construct(
        private readonly KontenHalaman $konten,
        private readonly SettingStore $settings,
        private readonly MediaStorage $media,
    ) {}

    public function index(): Response
    {
        $daftar = [];

        foreach (KontenHalaman::halaman() as $slug => $halaman) {
            $daftar[] = [
                'slug' => $slug,
                'judul' => $halaman['judul'],
                'ringkas' => $halaman['ringkas'],
                'diubah' => $this->jumlahTerisi($slug),
            ];
        }

        return inertia('admin/content/index', ['halaman' => $daftar]);
    }

    public function edit(string $halaman): Response
    {
        $info = KontenHalaman::halaman()[$halaman] ?? abort(404);

        return inertia('admin/content/form', [
            'halaman' => ['slug' => $halaman, 'judul' => $info['judul']],
            'bagian' => KontenHalaman::bagian($halaman),
            'nilai' => $this->konten->mentah($halaman),
            /*
             * Teks bawaan dikirim sebagai placeholder, bukan sebagai
             * nilai. Mengisinya sebagai nilai membuat setiap kolom
             * tampak sudah tersimpan, dan staf yang menyimpan form itu
             * akan membekukan seluruh teks kamus ke basis data —
             * termasuk yang tidak pernah ia maksud ubah.
             */
            'bawaan' => $this->konten->bawaan($halaman),
            'bawaanEn' => $this->konten->bawaan($halaman, inggris: true),
        ]);
    }

    public function update(Request $request, string $halaman): RedirectResponse
    {
        abort_unless(isset(KontenHalaman::halaman()[$halaman]), 404);

        $bagian = KontenHalaman::bagian($halaman);

        $request->validate($this->aturan($bagian), [], $this->namaKolom($bagian));

        foreach ($bagian as $satu) {
            foreach ($satu['kolom'] as $kolom) {
                $this->simpanKolom($request, $halaman, $kolom);
            }
        }

        return back()->with('success', 'Konten halaman tersimpan.');
    }

    /**
     * @param  list<array{judul: string, catatan?: string, kolom: list<array<string, mixed>>}>  $bagian
     * @return array<string, mixed>
     */
    private function aturan(array $bagian): array
    {
        $aturan = [];

        foreach ($bagian as $satu) {
            foreach ($satu['kolom'] as $kolom) {
                $kunci = $kolom['kunci'];

                foreach (['', '_en'] as $akhiran) {
                    $nama = $kunci.$akhiran;

                    $aturan += match ($kolom['jenis']) {
                        KontenHalaman::JENIS_PARAGRAF => [$nama => ['nullable', 'string', 'max:1000']],
                        KontenHalaman::JENIS_GAMBAR => [
                            $nama => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
                            'hapus_'.$nama => ['boolean'],
                        ],
                        KontenHalaman::JENIS_DAFTAR => [
                            $nama => ['nullable', 'array', 'max:12'],
                            $nama.'.*' => ['nullable', 'string', 'max:300'],
                        ],
                        KontenHalaman::JENIS_PASANGAN => [
                            $nama => ['nullable', 'array', 'max:8'],
                            $nama.'.*.nilai' => ['nullable', 'string', 'max:60'],
                            $nama.'.*.label' => ['nullable', 'string', 'max:120'],
                        ],
                        default => [$nama => ['nullable', 'string', 'max:300']],
                    };

                    /*
                     * Kolom yang angkanya dihitung otomatis wajib tetap
                     * memuat penandanya. Tanpa aturan ini, staf yang
                     * mengetik "12 Skema" akan membekukan angka yang
                     * langsung salah begitu skema ke-13 terbit — dan
                     * tidak ada yang menyadarinya sampai ada calon
                     * peserta yang menghitung sendiri.
                     */
                    if (isset($kolom['wajib_memuat'])) {
                        $aturan[$nama][] = function (string $atribut, mixed $nilai, callable $gagal) use ($kolom): void {
                            if (is_string($nilai) && trim($nilai) !== '' && ! str_contains($nilai, (string) $kolom['wajib_memuat'])) {
                                $gagal("Harus memuat {$kolom['wajib_memuat']} sebagai tempat angkanya.");
                            }
                        };
                    }
                }
            }
        }

        return $aturan;
    }

    /**
     * @param  list<array{judul: string, catatan?: string, kolom: list<array<string, mixed>>}>  $bagian
     * @return array<string, string>
     */
    private function namaKolom(array $bagian): array
    {
        $nama = [];

        foreach ($bagian as $satu) {
            foreach ($satu['kolom'] as $kolom) {
                $nama[$kolom['kunci']] = mb_strtolower((string) $kolom['label']);
                $nama[$kolom['kunci'].'_en'] = mb_strtolower((string) $kolom['label']).' (Inggris)';
            }
        }

        return $nama;
    }

    /**
     * @param  array<string, mixed>  $kolom
     */
    private function simpanKolom(Request $request, string $halaman, array $kolom): void
    {
        $kunci = $kolom['kunci'];

        if ($kolom['jenis'] === KontenHalaman::JENIS_GAMBAR) {
            $this->simpanGambar($request, $halaman, $kunci);

            return;
        }

        foreach (['', '_en'] as $akhiran) {
            $nama = $kunci.$akhiran;
            $nilai = $request->input($nama);

            if (is_array($nilai)) {
                $nilai = $this->bersihkanDaftar($nilai, $kolom['jenis']);
            }

            $this->settings->set("{$halaman}.{$nama}", $this->kosongkan($nilai));
        }
    }

    /**
     * Baris kosong dibuang sebelum disimpan.
     *
     * Middleware ConvertEmptyStringsToNull sudah mengubah kolom kosong
     * menjadi null, jadi yang disaring di sini adalah null — bukan
     * string kosong.
     *
     * @param  array<int, mixed>  $baris
     * @return list<mixed>
     */
    private function bersihkanDaftar(array $baris, string $jenis): array
    {
        $bersih = [];

        foreach ($baris as $satu) {
            if ($jenis === KontenHalaman::JENIS_PASANGAN) {
                $nilai = trim((string) ($satu['nilai'] ?? ''));
                $label = trim((string) ($satu['label'] ?? ''));

                /*
                 * Nilai tanpa labelnya masih berguna — kartunya tampil
                 * dengan angka besar saja. Label tanpa nilainya tidak:
                 * yang tergambar adalah kartu tanpa isi.
                 */
                if ($nilai === '') {
                    continue;
                }

                $bersih[] = ['nilai' => $nilai, 'label' => $label];

                continue;
            }

            $teks = trim((string) ($satu ?? ''));

            if ($teks !== '') {
                $bersih[] = $teks;
            }
        }

        return $bersih;
    }

    private function simpanGambar(Request $request, string $halaman, string $kunci): void
    {
        $jalurKunci = "{$halaman}.{$kunci}";
        $lama = $this->settings->get($jalurKunci);
        $lama = is_string($lama) && $lama !== '' ? $lama : null;

        if ($request->hasFile($kunci)) {
            $this->settings->set(
                $jalurKunci,
                $this->media->replace($lama, $request->file($kunci), self::FOLDER_GAMBAR),
            );

            return;
        }

        // Sama seperti foto pengajar: penghapusan tidak boleh ikut
        // berjalan setelah unggahan, karena jalur yang dibacanya sudah
        // berganti menjadi berkas yang baru saja tersimpan.
        if ($request->boolean('hapus_'.$kunci) && $lama !== null) {
            $this->media->delete($lama);
            $this->settings->set($jalurKunci, null);
        }
    }

    private function kosongkan(mixed $nilai): mixed
    {
        if (is_array($nilai)) {
            return $nilai === [] ? null : $nilai;
        }

        return $nilai === null || trim((string) $nilai) === '' ? null : $nilai;
    }

    /**
     * Berapa kolom yang sudah disesuaikan, untuk ditampilkan di daftar.
     */
    private function jumlahTerisi(string $halaman): int
    {
        $jumlah = 0;

        foreach ($this->konten->mentah($halaman) as $nilai) {
            if ($nilai !== null && $nilai !== '' && $nilai !== []) {
                $jumlah++;
            }
        }

        return $jumlah;
    }
}
