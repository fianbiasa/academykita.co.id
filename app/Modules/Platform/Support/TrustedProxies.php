<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Support;

/**
 * Perantara yang boleh dipercaya menyebutkan alamat pengunjung.
 *
 * academykita.co.id berada di belakang Cloudflare. Tanpa daftar ini,
 * `X-Forwarded-For` diabaikan dan `$request->ip()` mengembalikan alamat
 * Cloudflare — SAMA untuk setiap pengunjung di seluruh dunia.
 *
 * Akibatnya bukan sekadar statistik yang meleset:
 *
 * - ThrottleAccountEmails membatasi lima pendaftaran per menit "per IP".
 *   Ketika semua orang ber-IP sama, batas itu menjadi global — satu
 *   orang dapat mengunci pendaftaran bagi semua orang.
 * - Pencatatan klik afiliasi dan log aktivitas menyimpan alamat yang
 *   tidak menunjuk siapa pun.
 *
 * Mempercayai perantara berarti mempercayai apa yang dikatakannya.
 * Karena itu daftarnya disebutkan satu per satu, bukan `*`: permintaan
 * yang datang langsung ke alamat origin — melewati Cloudflare — tidak
 * berasal dari rentang ini, sehingga `X-Forwarded-For` karangannya
 * diabaikan dan alamat aslinya yang terpakai.
 */
final class TrustedProxies
{
    /**
     * Rentang milik Cloudflare, disalin dari
     * https://www.cloudflare.com/ips-v4 dan .../ips-v6 pada 30 November
     * 2026. Daftarnya jarang berubah; Cloudflare mengumumkan
     * perubahannya lebih dahulu. Perbarui dari sumber yang sama bila
     * pengunjung mulai terbaca ber-IP Cloudflare lagi.
     *
     * @var list<string>
     */
    private const CLOUDFLARE = [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ];

    /**
     * Perantara di dalam mesin itu sendiri.
     *
     * Hosting bersama kerap menaruh proksi sendiri di depan PHP,
     * sehingga yang terbaca sebagai lawan bicara langsung bukan
     * Cloudflare melainkan 127.0.0.1. Bila alamat itu tidak ikut
     * dipercaya, rantai `X-Forwarded-For` berhenti di situ dan seluruh
     * pengunjung terbaca sebagai localhost — persis kegagalan yang
     * hendak diperbaiki berkas ini, hanya dengan alamat yang berbeda.
     *
     * Aman ditambahkan karena situs ini hanya dapat dicapai publik
     * lewat Cloudflare: tidak ada pengunjung yang benar-benar datang
     * dari alamat loopback maupun jaringan privat.
     *
     * @var list<string>
     */
    private const LOKAL = [
        '127.0.0.1',
        '::1',
        '10.0.0.0/8',
        '172.16.0.0/12',
        '192.168.0.0/16',
        'fc00::/7',
    ];

    /**
     * @return list<string>
     */
    public static function ranges(): array
    {
        return array_merge(self::CLOUDFLARE, self::LOKAL);
    }
}
