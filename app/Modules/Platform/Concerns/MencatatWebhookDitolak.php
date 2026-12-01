<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Concerns;

use App\Modules\Platform\Models\WebhookEvent;
use Illuminate\Support\Facades\Log;

/**
 * Mencatat webhook yang ditolak karena tanda tangannya tidak cocok.
 *
 * Dulu penolakan hanya menambah satu baris `rejected_invalid` di tabel
 * webhook_events — tabel yang tidak pernah dibuka siapa pun. Akibatnya
 * pernah terjadi: kunci API kirim.id diputar, rahasia penanda tangan
 * webhook ikut berganti, dan selama lima jam SELURUH peristiwa
 * pengiriman email ditolak tanpa satu pun baris log. Email tetap
 * sampai, tetapi statusnya membeku di "queued" — halaman admin
 * menampilkan keadaan yang salah, dan tidak ada yang tahu.
 *
 * Yang menjadikannya diagnosis, bukan sekadar keluhan, adalah angka
 * penolakan beruntunnya. Satu penolakan adalah derau. Dua puluh lima
 * berturut-turut tanpa satu pun yang lolos hanya berarti satu hal:
 * rahasianya basi dan harus didaftarkan ulang.
 */
trait MencatatWebhookDitolak
{
    /**
     * Ambang ketika penolakan berhenti terlihat seperti derau.
     *
     * kirim.id mencoba ulang satu peristiwa hingga lima kali, jadi satu
     * rahasia basi sendirian sudah sanggup menghasilkan lima penolakan.
     * Tiga dipilih agar masalahnya terbaca sebelum percobaan ulangnya
     * habis, tanpa menuduh setiap permintaan nyasar sebagai kerusakan.
     */
    private const AMBANG_BERUNTUN = 3;

    private function catatTandaTanganDitolak(
        string $provider,
        ?string $event,
        int $panjangBody,
        ?string $ip,
    ): void {
        WebhookEvent::create([
            'provider' => $provider,
            'event' => $event,
            'external_id' => null,
            'payload' => ['raw_length' => $panjangBody],
            'ip_address' => $ip,
            'status' => 'rejected_invalid',
        ]);

        $beruntun = $this->penolakanBeruntun($provider);

        Log::warning('Webhook ditolak: tanda tangan tidak cocok.', [
            'provider' => $provider,
            'ip' => $ip,
            'penolakan_beruntun' => $beruntun,
            'dugaan' => $beruntun >= self::AMBANG_BERUNTUN
                ? 'Rahasia webhook kemungkinan basi — daftarkan ulang dari Pengaturan Integrasi.'
                : 'Satuan; mungkin permintaan asing.',
        ]);
    }

    /**
     * Berapa penolakan sejak peristiwa terakhir yang berhasil diproses.
     *
     * Dihitung dari id, bukan waktu: urutan penyimpanan adalah satu-satunya
     * urutan yang dijamin, sedangkan peristiwa webhook boleh datang tidak
     * berurut menurut dokumentasi kirim.id.
     */
    private function penolakanBeruntun(string $provider): int
    {
        $terakhirDiproses = WebhookEvent::query()
            ->where('provider', $provider)
            ->where('status', 'processed')
            ->max('id');

        return WebhookEvent::query()
            ->where('provider', $provider)
            ->where('status', 'rejected_invalid')
            ->when(
                $terakhirDiproses !== null,
                fn ($query) => $query->where('id', '>', $terakhirDiproses),
            )
            ->count();
    }
}
