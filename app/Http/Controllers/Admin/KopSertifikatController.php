<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Admin;

use App\Modules\Certification\Services\CertificatePdfRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Mengunggah stempel dan tanda tangan untuk sertifikat.
 *
 * Sebelumnya keduanya disalin ke server lewat SSH. Lima langkah manual
 * dengan tiga jebakan yang sama-sama tidak bergejala: namanya harus
 * diganti saat menyalin, kepemilikannya menjadi root bila disalin
 * sebagai root, dan foldernya harus dibuat lebih dulu. Bila satu saja
 * meleset, sertifikat tetap terbit — hanya tanpa tanda tangan — dan baru
 * ketahuan ketika ada perusahaan menanyakan keabsahannya.
 *
 * Lewat unggahan, ketiganya hilang sekaligus: namanya ditentukan
 * aplikasi, kepemilikannya benar karena PHP sendiri yang menulis, dan
 * foldernya dibuat saat dibutuhkan.
 *
 * Tinggal di composition root: berkasnya milik modul Certification,
 * sedangkan halaman pengaturannya milik Platform, dan keduanya tidak
 * boleh saling bergantung. Lihat dokumentasi/ARSITEKTUR.md §3.
 */
class KopSertifikatController
{
    /**
     * Berkas yang boleh diunggah, dipetakan ke nama simpanannya.
     *
     * Daftar tertutup. Nama berkas yang datang dari permintaan — betapa
     * pun divalidasi — adalah jalan menuju penulisan berkas sembarang.
     *
     * @var array<string, string>
     */
    private const BERKAS = [
        'tanda_tangan' => CertificatePdfRenderer::BERKAS_TANDA_TANGAN,
        'stempel' => CertificatePdfRenderer::BERKAS_STEMPEL,
    ];

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(self::BERKAS))],
            /*
             * PNG saja, dan itu bukan kerewelan. Stempel maupun tanda
             * tangan dibubuhkan menumpuk di atas garis nama; JPEG tidak
             * mengenal transparansi, sehingga yang tercetak adalah kotak
             * putih yang menutupi apa pun di bawahnya.
             */
            'berkas' => ['required', 'file', 'mimes:png', 'max:2048'],
        ], [], [
            'jenis' => 'jenis berkas',
            'berkas' => 'berkas',
        ]);

        $tujuan = CertificatePdfRenderer::jalurKop(self::BERKAS[$data['jenis']]);
        $folder = dirname($tujuan);

        if (! is_dir($folder)) {
            mkdir($folder, 0750, true);
        }

        $request->file('berkas')->move($folder, basename($tujuan));

        return back()->with('success', 'Berkas sertifikat diperbarui.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(self::BERKAS))],
        ]);

        $jalur = CertificatePdfRenderer::jalurKop(self::BERKAS[$data['jenis']]);

        if (is_file($jalur)) {
            unlink($jalur);
        }

        return back()->with('success', 'Berkas sertifikat dihapus.');
    }

    /**
     * Keadaan kedua berkas, untuk ditampilkan di halaman pengaturan.
     *
     * @return array<string, bool>
     */
    public static function terpasang(): array
    {
        $keadaan = [];

        foreach (self::BERKAS as $jenis => $nama) {
            $keadaan[$jenis] = is_file(CertificatePdfRenderer::jalurKop($nama));
        }

        return $keadaan;
    }
}
