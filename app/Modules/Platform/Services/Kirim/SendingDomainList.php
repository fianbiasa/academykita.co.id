<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services\Kirim;

use App\Modules\Platform\Exceptions\KirimRequestFailed;

/**
 * Daftar domain pengirim milik akun kirim.id.
 *
 * Diambil dari GET /v1/account, bukan GET /domains. Keduanya ada, tetapi
 * hanya `/account` yang bentuk responsnya didokumentasikan — contohnya
 * memperlihatkan `email.domains` berisi objek {id, domain, status}. Bentuk
 * respons `/domains` tidak tercantum di panduan mana pun, sehingga
 * memakainya berarti menebak nama kolom. `/account` juga sudah dipakai
 * tombol Uji Koneksi dan tidak memotong koin.
 *
 * Sumber: https://panduan.kirim.id/email/developer/autentikasi-api-key
 *         https://panduan.kirim.id/email/memulai/verifikasi-domain-pengirim
 */
class SendingDomainList
{
    /**
     * Satu-satunya status yang boleh mengirim, menurut panduan verifikasi
     * domain: "Hanya domain berstatus ini yang bisa mengirim email."
     */
    public const READY = 'active';

    public function __construct(private readonly KirimClient $client) {}

    /**
     * Domain yang terdaftar di akun, beserta statusnya.
     *
     * Domain yang belum aktif tetap ikut ditampilkan. Owner memang perlu
     * memilihnya lebih dulu agar pengiriman langsung jalan begitu
     * verifikasi DNS selesai — dan melihat statusnya di tempat yang sama
     * jauh lebih berguna daripada daftar yang diam-diam dipendekkan.
     *
     * @return list<array{id: int, domain: string, status: string, isReady: bool}>
     */
    public function all(): array
    {
        if (! $this->client->isConfigured()) {
            return [];
        }

        try {
            $account = $this->client->account();
        } catch (KirimRequestFailed) {
            // Halaman pengaturan harus tetap terbuka meski kunci API sudah
            // dicabut atau kuotanya habis — justru di situlah Owner
            // memperbaikinya.
            return [];
        }

        $domains = data_get($account, 'email.domains');

        if (! is_array($domains)) {
            return [];
        }

        $result = [];

        foreach ($domains as $domain) {
            if (! is_array($domain) || ! is_numeric($domain['id'] ?? null)) {
                continue;
            }

            $status = is_string($domain['status'] ?? null) ? $domain['status'] : 'unknown';

            $result[] = [
                'id' => (int) $domain['id'],
                'domain' => is_string($domain['domain'] ?? null) ? $domain['domain'] : '(tanpa nama)',
                'status' => $status,
                'isReady' => $status === self::READY,
            ];
        }

        return $result;
    }
}
