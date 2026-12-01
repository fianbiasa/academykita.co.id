<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Support;

use App\Modules\Platform\Contracts\SettingStore;

/**
 * Teks halaman publik yang dapat diubah dari area kerja.
 *
 * Sebelum ini seluruh teks beranda tinggal di `lang/{id,en}/ui.php`.
 * Mengganti satu kata di headline menuntut deploy — dan yang paling
 * sering ingin diubah justru itu: kalimat pemasaran.
 *
 * Yang TIDAK dipindahkan ke sini: label tombol navigasi ("Semua Jadwal
 * →"), teks keadaan kosong, dan seluruh teks antarmuka lain. Semuanya
 * tetap di kamus dan tetap dijaga KunciTerjemahanTest. Yang dibuka
 * hanyalah kalimat yang wajar diubah karena alasan pemasaran.
 *
 * **Kolom yang kosong jatuh kembali ke kamus.** Itu yang membuat
 * halaman ini aman: tidak ada nilai kosong yang dapat membuat satu
 * bagian beranda menjadi blank, dan versi Inggris tetap berjalan
 * meskipun hanya versi Indonesianya yang diisi.
 *
 * Daftarnya berupa data, bukan kode bercabang, supaya menambah halaman
 * berikutnya — Tentang Kami, Pelatihan Perusahaan — cukup menambah satu
 * entri di sini. Halaman adminnya tidak perlu disentuh.
 */
class KontenHalaman
{
    public const JENIS_TEKS = 'teks';

    public const JENIS_PARAGRAF = 'paragraf';

    public const JENIS_GAMBAR = 'gambar';

    /** Daftar baris berisi satu kolom teks. */
    public const JENIS_DAFTAR = 'daftar';

    /** Daftar baris berisi sepasang teks: nilai besar dan labelnya. */
    public const JENIS_PASANGAN = 'pasangan';

    public function __construct(private readonly SettingStore $settings) {}

    /**
     * Seluruh halaman yang kontennya dapat diubah.
     *
     * @return array<string, array{judul: string, ringkas: string}>
     */
    public static function halaman(): array
    {
        return [
            'beranda' => [
                'judul' => 'Beranda',
                'ringkas' => 'Hero, kartu statistik, dan bagian pembuka situs publik',
            ],
        ];
    }

    /**
     * Bagian dan kolom untuk sebuah halaman.
     *
     * Urutannya mengikuti urutan bagian di halaman aslinya, dari atas ke
     * bawah, supaya staf menyunting sambil membayangkan halamannya.
     *
     * @return list<array{judul: string, catatan?: string, kolom: list<array<string, mixed>>}>
     */
    public static function bagian(string $halaman): array
    {
        return match ($halaman) {
            'beranda' => self::beranda(),
            default => [],
        };
    }

    /**
     * Nilai seluruh kolom sebuah halaman, sudah jatuh-balik ke kamus.
     *
     * Dipanggil controller publik. Yang dikembalikan sudah siap pakai:
     * tidak ada kolom yang dapat bernilai kosong, dan bahasanya
     * mengikuti bahasa yang sedang aktif.
     *
     * @return array<string, mixed>
     */
    public function nilai(string $halaman): array
    {
        $hasil = [];
        $inggris = app()->getLocale() === 'en';

        foreach (self::bagian($halaman) as $bagian) {
            foreach ($bagian['kolom'] as $kolom) {
                $hasil[$kolom['kunci']] = $this->satu($halaman, $kolom, $inggris);
            }
        }

        return $hasil;
    }

    /**
     * Nilai mentah untuk halaman admin — apa adanya, tanpa jatuh-balik.
     *
     * Formulirnya harus menampilkan kolom kosong sebagai kosong, bukan
     * sebagai teks kamus. Kalau tidak, staf mengira teks itu sudah
     * tersimpan, lalu menyuntingnya setengah dan mengira sisanya aman —
     * padahal yang tampil tadi hanyalah bawaan yang akan ikut berubah
     * bila kamusnya diperbarui.
     *
     * @return array<string, mixed>
     */
    public function mentah(string $halaman): array
    {
        $hasil = [];

        foreach (self::bagian($halaman) as $bagian) {
            foreach ($bagian['kolom'] as $kolom) {
                foreach (['', '_en'] as $akhiran) {
                    $kunci = $kolom['kunci'].$akhiran;
                    $hasil[$kunci] = $this->settings->get("{$halaman}.{$kunci}");
                }
            }
        }

        return $hasil;
    }

    /**
     * Teks bawaan tiap kolom, untuk ditampilkan sebagai placeholder.
     *
     * Staf perlu melihat teks yang sedang tampil di situs tanpa harus
     * membuka situsnya — dan placeholder menyampaikan dua hal sekaligus:
     * inilah yang tampil sekarang, dan kolom ini memang boleh kosong.
     *
     * @return array<string, mixed>
     */
    public function bawaan(string $halaman, bool $inggris = false): array
    {
        $hasil = [];

        foreach (self::bagian($halaman) as $bagian) {
            foreach ($bagian['kolom'] as $kolom) {
                $hasil[$kolom['kunci']] = $this->dariKamus($kolom, $inggris);
            }
        }

        return $hasil;
    }

    /**
     * @param  array<string, mixed>  $kolom
     */
    private function satu(string $halaman, array $kolom, bool $inggris): mixed
    {
        $kunci = $kolom['kunci'];

        /*
         * Versi Inggris dicoba lebih dulu, lalu versi Indonesia TIDAK
         * dipakai sebagai cadangannya — yang dipakai adalah kamus
         * Inggris. Menjatuhkannya ke teks Indonesia akan menyelipkan
         * satu kalimat berbahasa Indonesia di tengah halaman berbahasa
         * Inggris, dan itu lebih buruk daripada teks bawaan yang
         * sekadar belum disesuaikan.
         */
        $tersimpan = $inggris
            ? $this->settings->get("{$halaman}.{$kunci}_en")
            : $this->settings->get("{$halaman}.{$kunci}");

        if ($this->terisi($tersimpan)) {
            return $tersimpan;
        }

        return $this->dariKamus($kolom, $inggris);
    }

    /**
     * @param  array<string, mixed>  $kolom
     */
    private function dariKamus(array $kolom, bool $inggris): mixed
    {
        $locale = $inggris ? 'en' : 'id';

        if (isset($kolom['kamus'])) {
            return __($kolom['kamus'], [], $locale);
        }

        if (isset($kolom['kamus_daftar'])) {
            return array_map(fn (string $k): string => (string) __($k, [], $locale), $kolom['kamus_daftar']);
        }

        if (isset($kolom['kamus_pasangan'])) {
            return array_map(
                fn (array $pasangan): array => [
                    'nilai' => (string) __($pasangan[0], [], $locale),
                    'label' => (string) __($pasangan[1], [], $locale),
                ],
                $kolom['kamus_pasangan'],
            );
        }

        return $kolom['bawaan'] ?? null;
    }

    private function terisi(mixed $nilai): bool
    {
        if (is_array($nilai)) {
            return $nilai !== [];
        }

        return $nilai !== null && trim((string) $nilai) !== '';
    }

    /**
     * @return list<array{judul: string, catatan?: string, kolom: list<array<string, mixed>>}>
     */
    private static function beranda(): array
    {
        return [
            [
                'judul' => 'Hero',
                'catatan' => 'Bagian paling atas beranda, berlatar navy.',
                'kolom' => [
                    [
                        'kunci' => 'hero_badge',
                        'label' => 'Lencana di atas judul',
                        'jenis' => self::JENIS_TEKS,
                        'kamus' => 'ui.home.badge',
                    ],
                    [
                        'kunci' => 'hero_headline',
                        'label' => 'Judul utama',
                        'jenis' => self::JENIS_TEKS,
                        'kamus' => 'ui.home.headline',
                    ],
                    [
                        'kunci' => 'hero_headline_accent',
                        'label' => 'Kata berwarna hijau di akhir judul',
                        'jenis' => self::JENIS_TEKS,
                        'kamus' => 'ui.home.headline_accent',
                        'bantuan' => 'Disambung di belakang judul utama, dicetak hijau.',
                    ],
                    [
                        'kunci' => 'hero_lead',
                        'label' => 'Paragraf pembuka',
                        'jenis' => self::JENIS_PARAGRAF,
                        'kamus' => 'ui.home.lead',
                    ],
                    [
                        'kunci' => 'hero_cta_programs',
                        'label' => 'Tombol utama',
                        'jenis' => self::JENIS_TEKS,
                        'kamus' => 'ui.home.cta_programs',
                    ],
                    [
                        'kunci' => 'hero_cta_schedule',
                        'label' => 'Tombol kedua',
                        'jenis' => self::JENIS_TEKS,
                        'kamus' => 'ui.home.cta_schedule',
                    ],
                    [
                        'kunci' => 'hero_photo',
                        'label' => 'Foto hero',
                        'jenis' => self::JENIS_GAMBAR,
                        'bantuan' => 'Dipasang di dalam lingkaran hijau. Dipotong bulat, '
                            .'jadi pastikan bagian pentingnya ada di tengah. '
                            .'Tanpa foto, lingkarannya tetap tampil sebagai cincin kosong.',
                        'rasio' => 'persegi',
                    ],
                ],
            ],
            [
                'judul' => 'Kartu Mengambang',
                'catatan' => 'Tiga kartu kecil di sekeliling lingkaran hero.',
                'kolom' => [
                    [
                        'kunci' => 'card_schemes_value',
                        'label' => 'Kartu 1 — angka',
                        'jenis' => self::JENIS_TEKS,
                        'kamus' => 'ui.home.card_schemes_value',
                        /*
                         * Angkanya tidak boleh diketik. Mengizinkannya
                         * berarti kartu ini dapat berbunyi "12 Skema"
                         * sementara katalognya berisi sembilan — dan
                         * tidak ada yang akan menyadarinya sampai ada
                         * calon peserta yang menghitung sendiri.
                         */
                        'bantuan' => 'Tulis :count di tempat angkanya. '
                            .'Angkanya dihitung otomatis dari jumlah skema terbit, '
                            .'jadi tidak pernah meleset.',
                        'wajib_memuat' => ':count',
                    ],
                    [
                        'kunci' => 'card_schemes_label',
                        'label' => 'Kartu 1 — keterangan',
                        'jenis' => self::JENIS_TEKS,
                        'kamus' => 'ui.home.card_schemes_label',
                    ],
                    [
                        'kunci' => 'card_audience_value',
                        'label' => 'Kartu 2 — judul',
                        'jenis' => self::JENIS_TEKS,
                        'bawaan' => 'Public & In-House',
                    ],
                    [
                        'kunci' => 'card_audience_label',
                        'label' => 'Kartu 2 — keterangan',
                        'jenis' => self::JENIS_TEKS,
                        'kamus' => 'ui.home.card_audience_label',
                    ],
                    [
                        'kunci' => 'card_recognised_value',
                        'label' => 'Kartu 3 — judul',
                        'jenis' => self::JENIS_TEKS,
                        'bawaan' => 'BNSP & Kemnaker',
                    ],
                    [
                        'kunci' => 'card_recognised_label',
                        'label' => 'Kartu 3 — keterangan',
                        'jenis' => self::JENIS_TEKS,
                        'kamus' => 'ui.home.card_recognised_label',
                    ],
                ],
            ],
            [
                'judul' => 'Jelajahi Bidang',
                'kolom' => [
                    [
                        'kunci' => 'fields_title',
                        'label' => 'Judul',
                        'jenis' => self::JENIS_TEKS,
                        'kamus' => 'ui.home.fields_title',
                    ],
                    [
                        'kunci' => 'fields_accent',
                        'label' => 'Kata berwarna hijau',
                        'jenis' => self::JENIS_TEKS,
                        'kamus' => 'ui.home.fields_accent',
                    ],
                    [
                        'kunci' => 'fields_subtitle',
                        'label' => 'Subjudul',
                        'jenis' => self::JENIS_PARAGRAF,
                        'kamus' => 'ui.home.fields_subtitle',
                    ],
                ],
            ],
            [
                'judul' => 'Mengapa Belajar bersama KITA',
                'kolom' => [
                    [
                        'kunci' => 'why_title',
                        'label' => 'Judul',
                        'jenis' => self::JENIS_TEKS,
                        'kamus' => 'ui.home.why_title',
                    ],
                    [
                        'kunci' => 'why_accent',
                        'label' => 'Kata berwarna hijau',
                        'jenis' => self::JENIS_TEKS,
                        'kamus' => 'ui.home.why_accent',
                    ],
                    [
                        'kunci' => 'why_cards',
                        'label' => 'Kartu nilai',
                        'jenis' => self::JENIS_PASANGAN,
                        'bantuan' => 'Empat kartu di sebelah kiri. Boleh ditambah atau dikurangi.',
                        'kamus_pasangan' => [
                            ['ui.home.why_card_practice_value', 'ui.home.why_card_practice_label'],
                            ['ui.home.why_card_mentor_value', 'ui.home.why_card_mentor_label'],
                            ['ui.home.why_card_tuk_value', 'ui.home.why_card_tuk_label'],
                            ['ui.home.why_card_partner_value', 'ui.home.why_card_partner_label'],
                        ],
                    ],
                    [
                        'kunci' => 'advantages',
                        'label' => 'Poin keunggulan',
                        'jenis' => self::JENIS_DAFTAR,
                        'bantuan' => 'Daftar bertanda centang. Boleh ditambah atau dikurangi.',
                        'kamus_daftar' => [
                            'ui.home.advantage_1',
                            'ui.home.advantage_2',
                            'ui.home.advantage_3',
                            'ui.home.advantage_4',
                            'ui.home.advantage_5',
                        ],
                    ],
                    [
                        'kunci' => 'cta_corporate',
                        'label' => 'Tombol pelatihan perusahaan',
                        'jenis' => self::JENIS_TEKS,
                        'kamus' => 'ui.home.cta_corporate',
                    ],
                ],
            ],
        ];
    }
}
