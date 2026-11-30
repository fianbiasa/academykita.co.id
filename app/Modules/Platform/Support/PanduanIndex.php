<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Support;

/**
 * Daftar isi panduan area kerja.
 *
 * Susunannya sengaja mengikuti menu sidebar persis — kelompok yang sama,
 * urutan yang sama. Staf yang tersesat di sebuah halaman mencari
 * panduannya dengan menelusuri nama yang ia lihat di layar, bukan nama
 * yang dipilih penulis dokumentasi.
 *
 * Kelompok "Sistem" hanya untuk Owner, sama seperti di sidebar: tidak ada
 * gunanya staf membaca panduan halaman yang tidak dapat ia buka.
 */
final class PanduanIndex
{
    /**
     * @var list<array{label: string, ownerOnly: bool, items: list<array{slug: string, title: string, summary: string}>}>
     */
    private const GROUPS = [
        [
            'label' => 'Memulai',
            'ownerOnly' => false,
            'items' => [
                ['slug' => 'dasbor', 'title' => 'Dashboard', 'summary' => 'Angka ringkas dan apa yang menunggu dikerjakan hari ini.'],
                ['slug' => 'pencarian', 'title' => 'Pencarian', 'summary' => 'Menemukan peserta, pendaftaran, atau tagihan lintas menu.'],
            ],
        ],
        [
            'label' => 'Katalog & Jadwal',
            'ownerOnly' => false,
            'items' => [
                ['slug' => 'bidang-pelatihan', 'title' => 'Bidang Pelatihan', 'summary' => 'Pengelompokan besar skema, dipakai menu dan filter situs.'],
                ['slug' => 'skema-pelatihan', 'title' => 'Skema Pelatihan', 'summary' => 'Produk pelatihan: syarat, biaya, dan lembaga sertifikasinya.'],
                ['slug' => 'lembaga-sertifikasi', 'title' => 'Lembaga Sertifikasi', 'summary' => 'BNSP, Kemnaker, Migas, dan penerbit sertifikat lainnya.'],
                ['slug' => 'batch-jadwal', 'title' => 'Batch & Jadwal', 'summary' => 'Angkatan nyata dengan tanggal, kuota, dan pengajarnya.'],
                ['slug' => 'kelas-online', 'title' => 'Kelas Online', 'summary' => 'Materi, kuis, dan cara kelas dijual atau dibuka gratis.'],
                ['slug' => 'seminar-event', 'title' => 'Seminar & Event', 'summary' => 'Acara sekali jalan beserta tiket dan daftar hadirnya.'],
            ],
        ],
        [
            'label' => 'Peserta & Sertifikasi',
            'ownerOnly' => false,
            'items' => [
                ['slug' => 'pendaftaran', 'title' => 'Pendaftaran', 'summary' => 'Alur satu pendaftar dari mendaftar sampai dinyatakan lulus.'],
                ['slug' => 'verifikasi-berkas', 'title' => 'Verifikasi Berkas', 'summary' => 'Memeriksa KTP, ijazah, dan berkas syarat lainnya.'],
                ['slug' => 'verifikasi-pembayaran', 'title' => 'Verifikasi Pembayaran', 'summary' => 'Menyetujui atau menolak bukti transfer.'],
                ['slug' => 'sertifikat', 'title' => 'Sertifikat', 'summary' => 'Menerbitkan, mencabut, dan menjaga keabsahan nomornya.'],
            ],
        ],
        [
            'label' => 'Korporat & Prospek',
            'ownerOnly' => false,
            'items' => [
                ['slug' => 'permintaan-korporat', 'title' => 'Permintaan Korporat', 'summary' => 'Pipeline permintaan in-house training dari perusahaan.'],
                ['slug' => 'perusahaan', 'title' => 'Perusahaan', 'summary' => 'Data klien korporat dan peserta yang diikutkannya.'],
                ['slug' => 'afiliasi', 'title' => 'Afiliasi', 'summary' => 'Mitra perujuk, tarif komisi, dan pencairannya.'],
                ['slug' => 'pesan-masuk', 'title' => 'Pesan Masuk', 'summary' => 'Pesan dari formulir kontak situs.'],
            ],
        ],
        [
            'label' => 'Konten Situs',
            'ownerOnly' => false,
            'items' => [
                ['slug' => 'artikel', 'title' => 'Artikel', 'summary' => 'Tulisan blog beserta SEO dan gambar sampulnya.'],
                ['slug' => 'kategori-tag', 'title' => 'Kategori & Tag', 'summary' => 'Pengelompokan artikel.'],
                ['slug' => 'testimoni', 'title' => 'Testimoni', 'summary' => 'Kesan alumni yang tampil di beranda.'],
                ['slug' => 'mitra', 'title' => 'Mitra', 'summary' => 'Logo perusahaan rekanan di situs publik.'],
                ['slug' => 'faq', 'title' => 'FAQ', 'summary' => 'Pertanyaan yang sering diajukan calon peserta.'],
                ['slug' => 'halaman-statis', 'title' => 'Halaman Statis', 'summary' => 'Tentang Kami, Kebijakan Privasi, dan sejenisnya.'],
            ],
        ],
        [
            'label' => 'Sistem',
            'ownerOnly' => true,
            'items' => [
                ['slug' => 'laporan', 'title' => 'Laporan', 'summary' => 'Angka pendapatan, pendaftaran, dan kelulusan.'],
                ['slug' => 'manajemen-akun', 'title' => 'Manajemen Akun', 'summary' => 'Menambah staf, mentor, dan mengatur perannya.'],
                ['slug' => 'jejak-audit', 'title' => 'Jejak Audit', 'summary' => 'Siapa mengubah apa, dan kapan.'],
                ['slug' => 'integrasi', 'title' => 'Integrasi', 'summary' => 'Kredensial kirim.id dan Duitku.'],
                ['slug' => 'pengaturan-sistem', 'title' => 'Pengaturan Sistem', 'summary' => 'Identitas lembaga, kontak, rekening, dan kebijakan.'],
            ],
        ],
    ];

    /**
     * Daftar isi yang boleh dilihat sebuah peran.
     *
     * @return list<array{label: string, items: list<array{slug: string, title: string, summary: string}>}>
     */
    public static function forOwner(bool $isOwner): array
    {
        $groups = [];

        foreach (self::GROUPS as $group) {
            if ($group['ownerOnly'] && ! $isOwner) {
                continue;
            }

            $groups[] = ['label' => $group['label'], 'items' => $group['items']];
        }

        return $groups;
    }

    /**
     * Satu halaman panduan beserta kelompoknya, atau null bila slug-nya
     * tidak dikenal — atau dikenal tetapi tidak boleh dibuka peran ini.
     *
     * @return array{slug: string, title: string, summary: string, group: string}|null
     */
    public static function find(string $slug, bool $isOwner): ?array
    {
        foreach (self::GROUPS as $group) {
            if ($group['ownerOnly'] && ! $isOwner) {
                continue;
            }

            foreach ($group['items'] as $item) {
                if ($item['slug'] === $slug) {
                    return $item + ['group' => $group['label']];
                }
            }
        }

        return null;
    }

    /**
     * Seluruh slug tanpa memandang peran. Dipakai tes penjaga yang
     * memastikan setiap entri daftar isi benar-benar punya berkasnya.
     *
     * @return list<string>
     */
    public static function allSlugs(): array
    {
        $slugs = [];

        foreach (self::GROUPS as $group) {
            foreach ($group['items'] as $item) {
                $slugs[] = $item['slug'];
            }
        }

        return $slugs;
    }
}
