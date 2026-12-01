<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Admin;

use App\Modules\Billing\Services\Duitku\KanalDuitku;
use Illuminate\Http\JsonResponse;

/**
 * Daftar kanal pembayaran yang aktif di akun Duitku.
 *
 * Tinggal di composition root, bukan di dalam modul Platform yang
 * memiliki halaman Pengaturan Integrasi: daftarnya milik Billing, dan
 * Platform tidak boleh bergantung padanya. Lihat dokumentasi/ARSITEKTUR.md §3.
 *
 * Dibaca atas permintaan, bukan saat halaman dibuka. Satu panggilan ke
 * Duitku bisa lambat, dan pemilik yang hanya ingin mengubah alamat email
 * tidak perlu menunggunya.
 */
class KanalDuitkuController
{
    /**
     * Nominal contoh untuk membaca daftar kanal.
     *
     * Duitku menyaring kanal menurut nominalnya — sebagian punya batas
     * minimum dan maksimum — jadi daftarnya harus ditanyakan dengan angka
     * tertentu. Dipilih lima juta: kira-kira sebesar satu pelatihan,
     * sehingga kanal yang tampil di sini benar juga saat peserta membayar.
     */
    private const NOMINAL_CONTOH = 5_000_000;

    public function __invoke(KanalDuitku $kanal): JsonResponse
    {
        $tersedia = $kanal->tersedia(self::NOMINAL_CONTOH);

        return response()->json([
            'channels' => array_map(
                fn (string $kode, array $kanal): array => [
                    'value' => $kode,
                    'label' => $kanal['label'],
                    /*
                     * Logo dan biaya ikut dikirim. Tanpa keduanya yang
                     * tampil di halaman pengaturan hanyalah kode dua
                     * huruf — "I1", "M2", "NQ" — dan tidak seorang pun
                     * dapat menebak bank mana yang sedang dicentang.
                     */
                    'logo' => $kanal['logo'],
                    'fee' => $kanal['fee'],
                ],
                array_keys($tersedia),
                array_values($tersedia),
            ),
        ]);
    }
}
