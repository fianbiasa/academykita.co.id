<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Jobs;

use App\Modules\Platform\Enums\EmailStatus;
use App\Modules\Platform\Exceptions\KirimRequestFailed;
use App\Modules\Platform\Models\EmailMessage;
use App\Modules\Platform\Services\Kirim\KirimClient;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Menyamakan status email dengan keadaan sebenarnya di kirim.id.
 *
 * Webhook bisa hilang. Pernah terjadi: kunci API diputar, rahasia penanda
 * tangan ikut berganti, dan selama lima jam seluruh peristiwa pengiriman
 * ditolak. Email tetap sampai, tetapi halaman admin menampilkan "Dalam
 * Antrean" untuk email yang sudah dibaca penerimanya.
 *
 * Sebab lain menghasilkan lubang yang sama: server sempat mati, pekerja
 * antrean menumpuk, atau kirim.id menyerah setelah lima kali percobaan
 * ulangnya habis. Pekerjaan ini menanyakan langsung dan menutup selisihnya.
 *
 * Arahnya sengaja satu arah: hanya email yang masih mengantre yang
 * ditanyakan. Status akhir yang sudah dicatat webhook lebih rinci daripada
 * ringkasan yang dipulangkan endpoint ini, dan tidak boleh ditimpa.
 */
class SyncEmailStatus implements ShouldQueue
{
    use Queueable;

    /**
     * Email yang baru dikirim dilewati: kirim.id masih memprosesnya, dan
     * menanyakannya hanya memastikan jawaban "queued".
     */
    public const MIN_AGE_MINUTES = 15;

    /**
     * Email yang sangat lama dibiarkan. Kalau status akhirnya tidak pernah
     * datang sampai sejauh ini, menanyakannya setiap jam selamanya hanya
     * menghabiskan kuota tanpa pernah mengubah apa pun.
     */
    public const MAX_AGE_DAYS = 7;

    /**
     * Batas per jalannya, agar satu detak tidak menahan antrean terlalu lama.
     */
    public const BATCH_SIZE = 50;

    public function handle(KirimClient $client): void
    {
        if (! $client->isConfigured()) {
            return;
        }

        $messages = EmailMessage::query()
            ->where('status', EmailStatus::Queued)
            ->whereNotNull('message_id')
            ->whereBetween('created_at', [
                now()->subDays(self::MAX_AGE_DAYS),
                now()->subMinutes(self::MIN_AGE_MINUTES),
            ])
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->get();

        foreach ($messages as $message) {
            $this->sync($client, $message);
        }
    }

    private function sync(KirimClient $client, EmailMessage $message): void
    {
        try {
            $jawaban = $client->get('messages/'.$message->message_id);
        } catch (KirimRequestFailed $exception) {
            // Satu email yang bermasalah tidak boleh menghentikan
            // rekonsiliasi email lain pada detak yang sama.
            Log::warning('Rekonsiliasi status email gagal.', [
                'message_id' => $message->message_id,
                'status' => $exception->statusCode,
                'message' => $exception->getMessage(),
            ]);

            return;
        }

        $status = is_string($jawaban['status'] ?? null) ? $jawaban['status'] : null;

        match ($status) {
            'delivered' => $message->update([
                'status' => EmailStatus::Delivered,
                'delivered_at' => $this->waktuPeristiwa($jawaban, 'delivered'),
            ]),
            'bounced' => $message->update([
                'status' => EmailStatus::Bounced,
                'bounced_at' => $this->waktuPeristiwa($jawaban, 'bounce'),
                'bounce_reason' => $this->alasan($jawaban),
            ]),
            'complained' => $message->update([
                'status' => EmailStatus::Complained,
                'complained_at' => $this->waktuPeristiwa($jawaban, 'complaint'),
            ]),
            /*
             * Gagal setelah diterima kirim.id. Alasannya hanya dicatat di
             * log, tidak disimpan: satu-satunya kolom alasan yang ada
             * bernama bounce_reason, dan menaruh kegagalan di sana membuat
             * staf membaca "memantul" untuk sesuatu yang bukan pantulan.
             */
            'failed' => $this->tandaiGagal($message, $jawaban),
            /*
             * Masih diproses kirim.id — queued, deferred, atau apa pun yang
             * belum final. Dibiarkan untuk detak berikutnya.
             */
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $jawaban
     */
    private function tandaiGagal(EmailMessage $message, array $jawaban): void
    {
        Log::warning('Email ditolak kirim.id setelah diterima.', [
            'message_id' => $message->message_id,
            'to' => $message->to,
            'alasan' => $this->alasan($jawaban),
        ]);

        $message->update(['status' => EmailStatus::Failed]);
    }

    /**
     * Waktu sebuah peristiwa menurut kirim.id, bukan waktu kita menanyakannya.
     *
     * Rekonsiliasi berjalan berjam-jam setelah kejadiannya, jadi memakai
     * now() akan mencatat email jam 12 siang sebagai terkirim tengah malam.
     * Zonanya dipindahkan lebih dulu: kirim.id menjawab dalam UTC, sedangkan
     * kolomnya dibaca sebagai WIB.
     *
     * @param  array<string, mixed>  $jawaban
     */
    private function waktuPeristiwa(array $jawaban, string $jenis): CarbonInterface
    {
        $peristiwa = is_array($jawaban['events'] ?? null) ? $jawaban['events'] : [];
        $waktu = null;

        foreach ($peristiwa as $satu) {
            // Yang terakhir yang menang: kirim.id boleh mencatat satu jenis
            // peristiwa lebih dari sekali, dan yang paling akhir adalah
            // keadaan terkininya.
            if (is_array($satu)
                && ($satu['type'] ?? null) === $jenis
                && is_string($satu['occurred_at'] ?? null)
            ) {
                $waktu = $satu['occurred_at'];
            }
        }

        return $waktu === null
            ? now()
            : Carbon::parse($waktu)->setTimezone(config('app.timezone'));
    }

    /**
     * @param  array<string, mixed>  $jawaban
     */
    private function alasan(array $jawaban): ?string
    {
        $alasan = $jawaban['failed_reason'] ?? null;

        return is_string($alasan) && $alasan !== ''
            ? mb_substr($alasan, 0, 250)
            : null;
    }
}
