<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace Tests\Feature;

use App\Modules\Platform\Contracts\EmailSender;
use App\Modules\Platform\Jobs\SendKirimEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Email yang dibuang harus meninggalkan jejak yang terlihat di produksi.
 *
 * Produksi berjalan dengan LOG_LEVEL=warning. Pesan `info` karena itu
 * tidak pernah ditulis sama sekali — dan selama pesan "integrasi belum
 * dikonfigurasi" ditulis di level itu, setiap email dibuang diam-diam
 * sementara operator hanya melihat berkas log yang kosong lalu
 * menyimpulkan tidak ada apa-apa yang terjadi.
 */
class LogPengirimanEmailTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<array{level: string, message: string}>
     */
    private function tangkapLog(callable $aksi): array
    {
        $tertangkap = [];

        Log::listen(function (MessageLogged $pesan) use (&$tertangkap): void {
            $tertangkap[] = ['level' => $pesan->level, 'message' => $pesan->message];
        });

        $aksi();

        return $tertangkap;
    }

    #[Test]
    public function email_yang_dilewati_dicatat_sebagai_peringatan(): void
    {
        // Tanpa kunci API dan domain pengirim, integrasinya tidak aktif.
        $job = new SendKirimEmail('budi@contoh.test', 'Uji', '<p>Uji</p>');

        $log = $this->tangkapLog(fn () => $job->handle(app(EmailSender::class)));

        $dilewati = array_values(array_filter(
            $log,
            fn (array $baris): bool => str_contains($baris['message'], 'dilewati')
                || str_contains($baris['message'], 'tidak dikirim'),
        ));

        $this->assertNotEmpty($dilewati, 'Email yang dibuang tidak meninggalkan jejak apa pun di log.');

        foreach ($dilewati as $baris) {
            $this->assertContains(
                $baris['level'],
                ['warning', 'error', 'critical', 'alert', 'emergency'],
                "Pesan \"{$baris['message']}\" ditulis di level {$baris['level']}; "
                .'produksi memakai LOG_LEVEL=warning dan tidak akan pernah menuliskannya.',
            );
        }
    }
}
