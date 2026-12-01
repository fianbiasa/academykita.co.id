<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Actions\Fortify\CreateNewUser;
use App\Modules\Billing\Contracts\PaymentCreator;
use App\Modules\Billing\Enums\PaymentProvider;
use App\Modules\Billing\Services\PaymentGatewayManager;
use App\Modules\Enrollment\Contracts\EnrollmentCreator;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Platform\Jobs\SendWhatsApp;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Shared\Models\User;
use App\Modules\Shared\Services\KodeMasukWhatsApp;
use App\Support\NomorWhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Response;
use Throwable;

/**
 * Pendaftaran pelatihan dalam satu halaman.
 *
 * Alur lamanya memutus orang tiga kali sebelum ia sempat membayar: login,
 * tembok verifikasi email, lalu halaman terpisah untuk mengunggah KTP,
 * ijazah, dan pas foto. Orang yang baru menemukan jadwal pelatihan dari
 * ponselnya menyerah jauh sebelum sampai ke rekening.
 *
 * Sekarang ketiganya berjalan di satu halaman: isi data (akunnya langsung
 * jadi), masukkan kode WhatsApp, pilih cara bayar. Berkas dikumpulkan
 * setelah pembayaran — pagarnya tidak hilang, hanya pindah ke tempat yang
 * memang menuntutnya, yaitu transisi Paid → Verified.
 *
 * Verifikasi memakai WhatsApp, bukan email. Nomornya sudah wajib diisi,
 * kodenya dimasukkan tanpa peserta perlu keluar membuka inbox, dan ia tidak
 * bergantung pada pengiriman email yang pernah macet berjam-jam.
 */
class PendaftaranBatchController
{
    /**
     * Akun yang sudah dibuat tetapi nomornya belum terbukti.
     *
     * Disimpan di sesi, bukan dikirim lewat formulir: id yang dapat
     * diketik sendiri berarti siapa pun dapat menebak id orang lain dan
     * mencoba kodenya.
     */
    private const SESI_CALON = 'pendaftaran.calon_id';

    public function __construct(
        private readonly EnrollmentCreator $enrollments,
        private readonly PaymentCreator $payments,
        private readonly PaymentGatewayManager $gateways,
        private readonly KodeMasukWhatsApp $kode,
        private readonly CreateNewUser $akunBaru,
    ) {}

    public function form(Request $request, Batch $batch): Response
    {
        $pengguna = $request->user();
        $calon = $this->calon($request);

        return inertia('public/batches/daftar', [
            'batch' => $this->ringkasanBatch($batch),
            'langkah' => match (true) {
                $pengguna instanceof User && $pengguna->sudahTerverifikasi() => 'bayar',
                $calon !== null => 'kode',
                default => 'data',
            },
            'calon' => $calon === null ? null : [
                'name' => $calon->name,
                'phoneMasked' => NomorWhatsApp::samar($calon->phone),
            ],
            'pengguna' => $pengguna instanceof User ? [
                'name' => $pengguna->name,
                'email' => $pengguna->email,
            ] : null,
            'metode' => array_map(
                fn (PaymentProvider $provider): array => [
                    'value' => $provider->value,
                    'label' => $provider->label(),
                    'description' => $provider->description(),
                ],
                $this->gateways->available(),
            ),
        ]);
    }

    /**
     * Membuat akun peserta, lalu mengirim kode ke nomornya.
     *
     * Akunnya dibuat lebih dulu, bukan sesudah kode cocok: kode dikirim ke
     * nomor milik sebuah akun, dan menyimpan sandi mentah di sesi selama
     * menunggu kode jauh lebih berbahaya daripada menyisakan akun yang
     * belum terverifikasi.
     */
    public function akun(Request $request, Batch $batch): RedirectResponse
    {
        // Aturan dan pembuatan profilnya dipakai ulang dari pendaftaran
        // biasa. Menyalinnya ke sini berarti dua tempat yang harus
        // diubah setiap kali syarat datanya berubah, dan satu di
        // antaranya pasti terlewat.
        $calon = $this->akunBaru->create($request->all());

        $request->session()->put(self::SESI_CALON, $calon->getKey());

        $this->kirimKode($calon);

        return to_route('batches.register.form', $batch)
            ->with('success', 'Kode verifikasi dikirim ke WhatsApp Anda. Berlaku 5 menit.');
    }

    public function kirimUlang(Request $request, Batch $batch): RedirectResponse
    {
        $calon = $this->calon($request);

        if ($calon === null) {
            return to_route('batches.register.form', $batch)
                ->withErrors(['kode' => 'Sesi pendaftaran sudah berakhir. Silakan isi data lagi.']);
        }

        $this->kirimKode($calon);

        return back()->with('success', 'Kode baru dikirim ke WhatsApp Anda.');
    }

    /**
     * Mencocokkan kode, menandai nomornya terbukti, lalu memasukkan peserta.
     */
    public function kode(Request $request, Batch $batch): RedirectResponse
    {
        $calon = $this->calon($request);

        if ($calon === null) {
            return to_route('batches.register.form', $batch)
                ->withErrors(['kode' => 'Sesi pendaftaran sudah berakhir. Silakan isi data lagi.']);
        }

        $request->validate(['kode' => ['required', 'string', 'size:6']]);

        if (! $this->kode->cocok($calon, (string) $request->input('kode'))) {
            return back()->withErrors([
                'kode' => 'Kode salah atau sudah kedaluwarsa. Minta kode baru bila perlu.',
            ]);
        }

        $calon->tandaiNomorTerverifikasi();

        $request->session()->forget(self::SESI_CALON);
        Auth::login($calon);
        $request->session()->regenerate();

        return to_route('batches.register.form', $batch);
    }

    /**
     * Mendaftarkan peserta dan menerbitkan tagihannya sekaligus.
     *
     * Satu penekanan tombol, bukan dua halaman: cara bayarnya sudah dipilih
     * di langkah ini, jadi tidak ada gunanya menerbitkan tagihan lebih dulu
     * lalu menanyakannya lagi di halaman berikutnya.
     */
    public function bayar(Request $request, Batch $batch): RedirectResponse
    {
        $tersedia = $this->gateways->available();

        $data = $request->validate([
            'metode' => [
                'required',
                Rule::in(array_map(fn (PaymentProvider $p): string => $p->value, $tersedia)),
            ],
        ], [], ['metode' => 'cara pembayaran']);

        try {
            $enrollment = $this->enrollments->create($batch, $request->user(), [
                'status' => EnrollmentStatus::PendingPayment,
            ]);
        } catch (Throwable $exception) {
            return back()->withErrors(['batch' => $exception->getMessage()]);
        }

        ['payment' => $payment] = $this->payments->handle(
            $enrollment,
            $request->user(),
            (float) $enrollment->total_amount,
            PaymentProvider::from($data['metode']),
        );

        return to_route('peserta.payments.show', $payment);
    }

    private function kirimKode(User $calon): void
    {
        $kode = $this->kode->terbitkan($calon);

        SendWhatsApp::dispatch(
            to: (string) NomorWhatsApp::baku($calon->phone),
            text: "Kode pendaftaran Academy KITA: *{$kode}*\n\n"
                .'Berlaku 5 menit. JANGAN berikan kode ini kepada siapa pun, '
                .'termasuk yang mengaku staf KITA.',
            purpose: 'enrollment.otp',
            idempotencyKey: 'daftar-otp-'.$calon->getKey().'-'.substr(hash('sha256', $kode), 0, 16),
            relatedType: $calon->getMorphClass(),
            relatedId: $calon->getKey(),
        );
    }

    private function calon(Request $request): ?User
    {
        $id = $request->session()->get(self::SESI_CALON);

        if (! is_int($id) && ! is_string($id)) {
            return null;
        }

        $calon = User::find($id);

        // Nomor yang sudah terbukti berarti langkahnya sudah lewat.
        return $calon?->phone_verified_at === null ? $calon : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function ringkasanBatch(Batch $batch): array
    {
        $batch->loadMissing('scheme:id,name,slug');

        return [
            'code' => $batch->code,
            'schemeName' => $batch->scheme->name,
            'startDate' => $batch->start_date->toDateString(),
            'endDate' => $batch->end_date->toDateString(),
            'locationName' => $batch->location_name,
            'price' => $batch->price,
        ];
    }
}
