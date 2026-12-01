<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Platform\Services\Kirim;

use App\Modules\Platform\Contracts\InvoiceIssuer;
use App\Modules\Platform\Exceptions\KirimRequestFailed;
use Illuminate\Support\Facades\Log;

/**
 * Penerbitan invoice lewat /v1/invoice/invoices.
 *
 * Sumber: https://panduan.kirim.id/invoice/developer/api-invoice
 *   POST   /v1/invoice/invoices              buat (publish: true -> status unpaid)
 *   POST   /v1/invoice/invoices/{id}/send    kirim email + lampiran PDF
 *   POST   /v1/invoice/invoices/{id}/paid    tandai lunas
 *
 * Catatan penting: penandaan lunas di kirim.id TIDAK otomatis. Sistem kita
 * yang memutuskan lunas — lewat verifikasi staf — lalu memberi tahu kirim.id.
 * Dokumentasi mereka tidak menyediakan webhook pembayaran untuk invoice.
 */
class KirimInvoiceIssuer implements InvoiceIssuer
{
    public function __construct(private readonly KirimClient $client) {}

    public function isConfigured(): bool
    {
        return $this->client->isConfigured();
    }

    public function create(
        array $customer,
        array $items,
        string $issueDate,
        ?string $dueDate = null,
        ?string $number = null,
        ?string $notes = null,
    ): ?array {
        $payload = array_filter([
            'customer' => array_filter(
                $customer,
                fn (mixed $value): bool => $value !== null && $value !== '',
            ),
            'items' => $items,
            'issue_date' => $issueDate,
            'due_date' => $dueDate,
            'number' => $number,
            'notes' => $notes,
            'publish' => true,
        ], fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);

        $invoice = $this->client->post('/invoice/invoices', $payload);

        if (! is_numeric($invoice['id'] ?? null)) {
            return null;
        }

        /*
         * Tautan publiknya belum tentu ikut di respons pembuatan.
         *
         * `publish` berlangsung sebagai akibat dari permintaan yang sama,
         * dan jawabannya kerap sudah disusun sebelum tautannya terbit —
         * sehingga `public_url` dan `pdf_url` pulang sebagai null. Dulu
         * null itu ikut tersimpan apa adanya, dan satu-satunya gejalanya
         * adalah tautan "Lihat invoice resmi" yang tidak pernah muncul di
         * halaman tagihan peserta, walau invoicenya ada dan sudah
         * terkirim.
         *
         * Dibaca ulang sekali saja, hanya ketika memang kosong.
         */
        if (($invoice['public_url'] ?? null) === null) {
            $segar = $this->client->get('/invoice/invoices/'.$invoice['id']);
            $invoice = is_array($segar['data'] ?? null) ? $segar['data'] : $segar;
        }

        return [
            'id' => (int) $invoice['id'],
            'number' => (string) ($invoice['number'] ?? ''),
            'status' => (string) ($invoice['status'] ?? 'unpaid'),
            'public_url' => is_string($invoice['public_url'] ?? null) ? $invoice['public_url'] : null,
            'pdf_url' => is_string($invoice['pdf_url'] ?? null) ? $invoice['pdf_url'] : null,
        ];
    }

    public function send(int $invoiceId, ?string $to = null, ?string $note = null): bool
    {
        // Dokumentasi membatasi penerima hanya ke email pelanggan invoice
        // atau pemilik akun; alamat lain membuat seluruh permintaan ditolak.
        $payload = array_filter([
            'to' => $to === null ? null : [$to],
            'note' => $note,
            'attach_pdf' => true,
        ], fn (mixed $value): bool => $value !== null);

        return $this->attempt(
            fn (): array => $this->client->post("/invoice/invoices/{$invoiceId}/send", $payload),
            "mengirim invoice {$invoiceId}",
        );
    }

    public function markPaid(int $invoiceId): bool
    {
        return $this->attempt(
            fn (): array => $this->client->post("/invoice/invoices/{$invoiceId}/paid", []),
            "menandai invoice {$invoiceId} lunas",
        );
    }

    /**
     * @param  callable(): array<string, mixed>  $operation
     */
    private function attempt(callable $operation, string $description): bool
    {
        try {
            $operation();

            return true;
        } catch (KirimRequestFailed $exception) {
            // Kegagalan di sisi penyedia tidak boleh menggagalkan alur kita.
            // Invoice adalah pelengkap; kebenaran pembayaran ada di basis
            // data kita sendiri.
            Log::warning("Gagal {$description} di kirim.id.", [
                'status' => $exception->statusCode,
                'message' => $exception->getMessage(),
                'errors' => $exception->errors,
            ]);

            return false;
        }
    }
}
