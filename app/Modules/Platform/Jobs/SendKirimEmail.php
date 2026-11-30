<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Jobs;

use App\Modules\Platform\Contracts\EmailSender;
use App\Modules\Platform\Enums\EmailStatus;
use App\Modules\Platform\Exceptions\KirimRequestFailed;
use App\Modules\Platform\Models\EmailMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mengirim satu email operasional lewat kirim.id.
 *
 * Dijalankan di antrean karena melibatkan permintaan HTTP ke layanan luar:
 * peserta tidak boleh menunggu balasan kirim.id saat menekan tombol.
 */
class SendKirimEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    /**
     * Jeda bertambah: masalah sementara di sisi penyedia biasanya pulih
     * dalam hitungan menit.
     *
     * @var list<int>
     */
    public array $backoff = [30, 120, 300, 900];

    /**
     * Seluruhnya `public readonly`, bukan `private`.
     *
     * Isinya memang tidak boleh berubah setelah job dibuat, tetapi harus
     * dapat dibaca pengujian. Selama privat, tidak ada satu pun tes yang
     * mampu memeriksa ISI surat yang dikirim — yang teruji hanya bahwa
     * sebuah job terantre, bukan bahwa suratnya memuat tautan yang benar.
     *
     * @param  array<string, scalar|null>  $metadata
     */
    public function __construct(
        public readonly string $to,
        public readonly string $subject,
        public readonly string $html,
        public readonly ?string $idempotencyKey = null,
        public readonly array $metadata = [],
        public readonly ?string $purpose = null,
        public readonly ?string $relatedType = null,
        public readonly ?int $relatedId = null,
    ) {}

    public function handle(EmailSender $sender): void
    {
        if (! $sender->isConfigured()) {
            /*
              * `warning`, bukan `info`. Produksi berjalan dengan
              * LOG_LEVEL=warning, sehingga pesan `info` tidak pernah
              * ditulis sama sekali. Padahal inilah keadaan yang PALING
              * perlu terlihat: setiap email dibuang diam-diam, dan yang
              * dilihat operator hanyalah berkas log yang kosong.
              *
              * Tetap bukan kegagalan job — mengulang tidak akan mengubah
              * apa pun sampai admin mengisi kunci API dan memilih domain
              * pengirim — tetapi operator harus tahu.
              */
            Log::warning('Email dilewati: integrasi kirim.id belum dikonfigurasi.', [
                'to' => $this->to,
                'subject' => $this->subject,
            ]);

            $this->record(null, EmailStatus::Skipped);

            return;
        }

        try {
            $messageId = $sender->send(
                $this->to,
                $this->subject,
                $this->html,
                $this->idempotencyKey,
                $this->metadata,
            );

            // Dicatat agar webhook — yang hanya membawa message_id — dapat
            // ditautkan kembali ke peserta dan pendaftarannya.
            $this->record($messageId, EmailStatus::Queued);
        } catch (KirimRequestFailed $exception) {
            if ($exception->isPermanent()) {
                // Kunci salah, scope kurang, atau alamat tidak valid —
                // mengulang hanya menghabiskan kuota tanpa pernah berhasil.
                Log::warning('Email ditolak kirim.id dan tidak diulang.', [
                    'to' => $this->to,
                    'status' => $exception->statusCode,
                    'message' => $exception->getMessage(),
                    'errors' => $exception->errors,
                ]);

                $this->record(null, EmailStatus::Failed);
                $this->fail($exception);

                return;
            }

            if ($exception->retryAfterSeconds !== null) {
                $this->release($exception->retryAfterSeconds);

                return;
            }

            throw $exception;
        }
    }

    private function record(?string $messageId, EmailStatus $status): void
    {
        $attributes = [
            'message_id' => $messageId,
            'to' => $this->to,
            'subject' => $this->subject,
            'purpose' => $this->purpose,
            'related_type' => $this->relatedType,
            'related_id' => $this->relatedId,
            'status' => $status,
        ];

        // Tanpa message_id tidak ada yang bisa dijadikan kunci pencocokan —
        // email yang dilewati atau gagal dicatat sebagai baris baru.
        if ($messageId === null) {
            EmailMessage::create($attributes);

            return;
        }

        EmailMessage::updateOrCreate(['message_id' => $messageId], $attributes);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Pengiriman email operasional gagal permanen.', [
            'to' => $this->to,
            'subject' => $this->subject,
            'reason' => $exception->getMessage(),
        ]);
    }
}
