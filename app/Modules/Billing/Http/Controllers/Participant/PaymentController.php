<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Http\Controllers\Participant;

use App\Modules\Billing\Actions\SubmitPaymentProof;
use App\Modules\Billing\Enums\PaymentProvider;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Exceptions\GatewayRequestFailed;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Services\Duitku\KanalDuitku;
use App\Modules\Billing\Services\PaymentGatewayManager;
use App\Modules\Billing\Services\Qris\QrisQrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Inertia\Response;
use InvalidArgumentException;

class PaymentController
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly SubmitPaymentProof $submitProof,
        private readonly KanalDuitku $channels,
        private readonly QrisQrCode $qrCode,
    ) {}

    public function index(Request $request): Response
    {
        return inertia('participant/payments/index', [
            'payments' => Payment::query()
                ->where('user_id', $request->user()->id)
                ->latest()
                ->get()
                ->map(fn (Payment $payment): array => [
                    'invoiceNumber' => $payment->invoice_number,
                    'totalAmount' => $payment->total_amount,
                    'status' => $payment->status->value,
                    'statusLabel' => $payment->status->label(),
                    'providerLabel' => $payment->provider->label(),
                    'expiresAt' => $payment->expires_at?->toDateTimeString(),
                    'paidAt' => $payment->paid_at?->toDateTimeString(),
                    'createdAt' => $payment->created_at?->toDateString(),
                ])
                ->all(),
        ]);
    }

    public function show(Request $request, Payment $payment): Response
    {
        abort_unless($payment->user_id === $request->user()->id, 403);

        $payment->load('proofs');

        return inertia('participant/payments/show', [
            'payment' => [
                'invoiceNumber' => $payment->invoice_number,
                'totalAmount' => $payment->total_amount,
                'status' => $payment->status->value,
                'statusLabel' => $payment->status->label(),
                'providerLabel' => $payment->provider->label(),
                'expiresAt' => $payment->expires_at?->toDateTimeString(),
                'paidAt' => $payment->paid_at?->toDateTimeString(),
                'isExpired' => $payment->isExpired(),
                // Kosong bila integrasi invoice belum dikonfigurasi atau
                // penerbitannya masih dalam antrean. Halaman pembayaran
                // tetap lengkap tanpa ini.
                'invoiceUrl' => $payment->external_invoice_url,
                'proofs' => $payment->proofs->map(fn ($proof): array => [
                    'id' => $proof->id,
                    'senderName' => $proof->sender_name,
                    'senderBank' => $proof->sender_bank,
                    'transferredAt' => $proof->transferred_at?->toDateString(),
                    'amount' => $proof->amount,
                    'status' => $proof->status->value,
                    'statusLabel' => $proof->status->label(),
                    'rejectionReason' => $proof->rejection_reason,
                    'url' => URL::temporarySignedRoute(
                        'payments.proof',
                        now()->addMinutes(15),
                        ['proof' => $proof->id],
                    ),
                ])->all(),
            ],
            'instruction' => $this->instruction($payment),
            'providers' => $this->providerOptions(),
            'currentProvider' => $payment->provider->value,
            'canChooseProvider' => $this->mayChooseProvider($payment)
                && count($this->gateways->available()) > 1,
            'kanal' => $this->kanalOptions($payment),
            'kanalTerpilih' => $payment->method !== '' ? $payment->method : null,
        ]);
    }

    /**
     * Mengganti cara membayar sebuah tagihan yang belum lunas.
     *
     * Tagihannya sendiri tidak diterbitkan ulang: nomor invoice, nominal,
     * dan tenggatnya tetap. Yang berganti hanyalah cara membayarnya —
     * seseorang yang terlanjur memilih transfer manual lalu sadar sedang
     * tidak di depan m-banking tidak perlu mendaftar ulang dari awal.
     */
    public function chooseProvider(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id, 403);
        abort_unless($this->mayChooseProvider($payment), 403);

        $validated = $request->validate([
            'provider' => [
                'required',
                Rule::enum(PaymentProvider::class),
                /*
                 * Tidak cukup memeriksa bahwa nilainya ada di enum.
                 * Duitku hanya boleh dipilih ketika kredensialnya sudah
                 * diisi; tanpa penyaring ini peserta dapat mengirim
                 * "duitku" sendiri dan menabrak galat dari gateway.
                 */
                Rule::in(array_map(
                    fn (PaymentProvider $provider): string => $provider->value,
                    $this->gateways->available(),
                )),
            ],
        ], [], ['provider' => 'cara pembayaran']);

        $provider = PaymentProvider::from($validated['provider']);

        if ($provider !== $payment->provider) {
            /*
             * Seluruh jejak penyedia lama ikut dibuang. Tautan Duitku
             * maupun QR gateway QRIS terikat pada tagihan yang
             * diterbitkannya; menyimpannya setelah peserta kembali ke
             * transfer manual berarti dua jalan pembayaran hidup
             * sekaligus untuk satu tagihan.
             *
             * Kunci idempotensinya ikut dikosongkan. Dipertahankan, ia
             * akan dipakai lagi saat peserta kembali ke penyedia yang
             * sama — dan gateway menjawabnya dengan tagihan lama yang
             * sudah kedaluwarsa, bukan QR yang baru.
             */
            $payment->update([
                'provider' => $provider,
                'payment_url' => null,
                'gateway_reference' => null,
                'gateway_idempotency_key' => null,
                'qris_payload' => null,
                'raw_response' => null,
                'method' => null,
                'method_label' => null,
            ]);
        }

        return back();
    }

    /**
     * Memilih kanal Duitku — BCA VA, QRIS, OVO, dan seterusnya.
     *
     * Tanpa ini peserta mendarat di halaman Duitku yang menyodorkan
     * seluruh kanal akun merchant: kartu kredit, paylater, belasan
     * virtual account bank yang tidak dipakai siapa pun di sini. Yang
     * ditawarkan kini ditentukan admin, dan peserta memilih sebelum
     * meninggalkan situs ini.
     *
     * Tautan pembayaran lama dibuang: tautan Duitku terikat pada kanal
     * yang menerbitkannya, jadi mempertahankannya berarti peserta
     * memilih BCA lalu tetap diantar ke kanal sebelumnya.
     */
    public function chooseChannel(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id, 403);
        abort_unless($this->mayChooseProvider($payment), 403);
        abort_unless($payment->provider === PaymentProvider::Duitku, 403);

        $ditawarkan = $this->channels->ditawarkan((int) round((float) $payment->total_amount));

        $validated = $request->validate([
            'kanal' => ['required', 'string', Rule::in(array_keys($ditawarkan))],
        ], [], ['kanal' => 'metode pembayaran']);

        $payment->update([
            'method' => $validated['kanal'],
            'method_label' => $ditawarkan[$validated['kanal']]['label'],
            'payment_url' => null,
            'gateway_reference' => null,
        ]);

        return back();
    }

    /**
     * Cara pembayaran hanya boleh diganti selama tagihannya masih
     * terbuka dan belum kedaluwarsa. Bukti transfer yang sudah menunggu
     * verifikasi pun menutup pilihan: staf sedang memeriksanya.
     */
    private function mayChooseProvider(Payment $payment): bool
    {
        return $payment->status === PaymentStatus::Pending
            && ! $payment->isExpired();
    }

    /**
     * Kanal yang ditawarkan untuk tagihan ini.
     *
     * Kosong berarti admin belum menentukan apa pun, dan perilakunya
     * kembali seperti sebelum fitur ini ada: peserta diarahkan ke
     * halaman Duitku dan memilih di sana.
     *
     * @return list<array{value: string, label: string, logo: ?string, fee: int}>
     */
    private function kanalOptions(Payment $payment): array
    {
        if ($payment->provider !== PaymentProvider::Duitku || ! $this->mayChooseProvider($payment)) {
            return [];
        }

        $ditawarkan = $this->channels->ditawarkan((int) round((float) $payment->total_amount));

        $daftar = [];

        foreach ($ditawarkan as $kode => $kanal) {
            $daftar[] = [
                'value' => $kode,
                'label' => $kanal['label'],
                'logo' => $kanal['logo'],
                'fee' => $kanal['fee'],
            ];
        }

        return $daftar;
    }

    /**
     * @return list<array{value: string, label: string, description: string}>
     */
    private function providerOptions(): array
    {
        return array_map(
            fn (PaymentProvider $provider): array => [
                'value' => $provider->value,
                'label' => $provider->label(),
                'description' => $provider->description(),
            ],
            $this->gateways->available(),
        );
    }

    public function storeProof(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'sender_name' => ['required', 'string', 'max:150'],
            'sender_bank' => ['nullable', 'string', 'max:80'],
            'transferred_at' => ['nullable', 'date', 'before_or_equal:now'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'file' => ['required', File::types(['jpg', 'jpeg', 'png', 'pdf'])->max(3 * 1024)],
        ], [], [
            'sender_name' => 'nama pengirim',
            'sender_bank' => 'bank pengirim',
            'transferred_at' => 'waktu transfer',
            'amount' => 'nominal',
            'file' => 'bukti transfer',
        ]);

        $this->submitProof->handle($payment, $request->file('file'), [
            'sender_name' => $validated['sender_name'],
            'sender_bank' => $validated['sender_bank'] ?? null,
            'transferred_at' => $validated['transferred_at'] ?? null,
            'amount' => isset($validated['amount']) ? (float) $validated['amount'] : null,
        ]);

        return back()->with(
            'success',
            'Bukti transfer diterima. Tim KITA memverifikasi dalam 1x24 jam kerja.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function instruction(Payment $payment): array
    {
        try {
            $instruction = $this->gateways->for($payment->provider)->createPayment($payment);
        } catch (GatewayRequestFailed|InvalidArgumentException $e) {
            /*
             * Gateway yang sedang bermasalah tidak boleh ikut menjatuhkan
             * halaman tagihan. Tanpa penangkapan ini, peserta yang
             * terlanjur memilih pembayaran online akan menghadapi layar
             * galat — dan kehilangan satu-satunya tempat untuk kembali ke
             * transfer manual.
             */
            report($e);

            return [
                'kind' => 'unavailable',
                'details' => [],
                'redirectUrl' => null,
                'qrisPayload' => null,
                'qrisImage' => null,
                'note' => 'Pembayaran online sedang tidak dapat dihubungi. '
                    .'Coba beberapa saat lagi, atau pilih transfer manual di atas.',
            ];
        }

        return [
            'kind' => $instruction->kind,
            'details' => $instruction->details,
            'redirectUrl' => $instruction->redirectUrl,
            'qrisPayload' => $instruction->qrisPayload,
            /*
             * QR digambar di server. Tidak ada pustaka QR di sisi
             * peramban, dan menambahkannya hanya demi satu gambar
             * membebani setiap halaman lain yang tidak memerlukannya.
             */
            'qrisImage' => $this->qrCode->dataUri($instruction->qrisPayload),
            'note' => $instruction->note,
        ];
    }
}
