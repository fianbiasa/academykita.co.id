<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Http\Controllers\Auth;

use App\Modules\Platform\Jobs\SendWhatsApp;
use App\Modules\Platform\Rules\TurnstileValid;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use App\Modules\Shared\Services\KodeMasukWhatsApp;
use App\Rules\NomorWhatsAppSah;
use App\Support\NomorWhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Inertia\Response;

/**
 * Masuk dengan kode WhatsApp, tanpa kata sandi.
 *
 * Akun peserta tidak punya sandi: mereka mendaftar sekali dan masuk
 * beberapa kali setahun, dan sandi yang dibuat sambil lalu di tengah
 * pendaftaran hampir pasti terlupa sebelum dipakai.
 *
 * HANYA untuk peserta, dan itu batas yang disengaja. Pemilik dan staf
 * memegang kendali atas uang serta data seluruh peserta; memberi mereka
 * jalan masuk berbasis kode berarti satu nomor yang dibajak melewati
 * sandi dan dua faktor sekaligus. Mereka tetap masuk dengan sandi.
 *
 * Berbeda dari KodeWhatsAppController yang bertetangga: yang itu faktor
 * KEDUA setelah sandi, khusus Owner dan Staf. Keduanya sengaja tidak
 * disatukan — satu percabangan peran yang keliru di kelas gabungan
 * membuka jalan masuk tanpa sandi bagi pemilik.
 */
class MasukWhatsAppController
{
    /**
     * Akun yang kodenya sedang ditunggu.
     *
     * Di sesi, bukan di formulir: id yang dapat diketik sendiri berarti
     * siapa pun dapat menebak id orang lain lalu mencoba kodenya.
     */
    private const SESI = 'masuk-wa.user_id';

    public function __construct(private readonly KodeMasukWhatsApp $kode) {}

    public function form(Request $request): Response
    {
        $menunggu = $this->menunggu($request);

        return inertia('auth/masuk-whatsapp', [
            'langkah' => $menunggu === null ? 'nomor' : 'kode',
            'phoneMasked' => $menunggu === null
                ? null
                : NomorWhatsApp::samar($menunggu->phone),
        ]);
    }

    /**
     * Mengirim kode ke nomor yang diketik.
     *
     * Jawabannya SELALU sama, terdaftar atau tidak. Membedakannya mengubah
     * halaman ini menjadi alat memeriksa nomor siapa saja yang pernah
     * ikut pelatihan di sini.
     */
    public function kirim(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:25', new NomorWhatsAppSah],
            TurnstileValid::FIELD => [new TurnstileValid($request->ip())],
        ], [], ['phone' => 'nomor WhatsApp']);

        $peserta = User::query()
            ->where('phone', NomorWhatsApp::baku($data['phone']))
            ->where('role', UserRole::Participant)
            ->where('is_active', true)
            ->first();

        if ($peserta !== null) {
            $request->session()->put(self::SESI, $peserta->getKey());
            $this->kirimKode($peserta);
        } else {
            /*
             * Jawaban ke pengunjung tetap sama persis — membedakannya
             * mengubah halaman ini menjadi alat memeriksa nomor siapa
             * saja yang pernah ikut pelatihan di sini.
             *
             * Tetapi tanpa jejak di log, kegagalannya tidak terlihat
             * dari mana pun: tidak ada baris whatsapp_messages yang
             * lahir, tidak ada job yang gagal, dan layarnya menyatakan
             * kodenya sudah dikirim. Pada 3 Desember 2026 tidak satu pun
             * OTP masuk pernah terkirim — akun pesertanya sudah dihapus
             * — dan tidak ada apa pun yang menunjukkannya.
             *
             * Nomornya disamarkan. Ini log operasional, bukan tempat
             * menyimpan nomor orang yang bahkan tidak punya akun di sini.
             */
            Log::info('Masuk WhatsApp: nomor tidak cocok dengan akun peserta aktif.', [
                'phone' => NomorWhatsApp::samar($data['phone']),
                'ip' => $request->ip(),
            ]);
        }

        return to_route('masuk.whatsapp')->with(
            'success',
            'Jika nomor itu terdaftar, kodenya sudah dikirim lewat WhatsApp. Berlaku 5 menit.',
        );
    }

    public function masuk(Request $request): RedirectResponse
    {
        $peserta = $this->menunggu($request);

        if ($peserta === null) {
            return to_route('masuk.whatsapp')
                ->withErrors(['kode' => 'Sesi sudah berakhir. Masukkan nomor Anda lagi.']);
        }

        $request->validate(['kode' => ['required', 'string', 'size:6']]);

        if (! $this->kode->cocok($peserta, (string) $request->input('kode'))) {
            return back()->withErrors([
                'kode' => 'Kode salah atau sudah kedaluwarsa. Minta kode baru bila perlu.',
            ]);
        }

        /*
         * Nomornya ikut tertandai terbukti. Peserta yang dulu mendaftar
         * lewat halaman daftar biasa belum pernah membuktikan nomornya,
         * dan kode yang baru saja cocok adalah bukti itu sendiri.
         */
        if ($peserta->phone_verified_at === null) {
            $peserta->tandaiNomorTerverifikasi();
        }

        $request->session()->forget(self::SESI);
        Auth::login($peserta);
        $request->session()->regenerate();

        return to_route('peserta.dashboard');
    }

    private function kirimKode(User $peserta): void
    {
        $kode = $this->kode->terbitkan($peserta);

        SendWhatsApp::dispatch(
            to: (string) NomorWhatsApp::baku($peserta->phone),
            text: "Kode masuk Academy KITA: *{$kode}*\n\n"
                .'Berlaku 5 menit. JANGAN berikan kode ini kepada siapa pun, '
                .'termasuk yang mengaku staf KITA.',
            purpose: 'masuk.otp',
            idempotencyKey: 'masuk-wa-'.$peserta->getKey().'-'.substr(hash('sha256', $kode), 0, 16),
            relatedType: $peserta->getMorphClass(),
            relatedId: $peserta->getKey(),
        );
    }

    private function menunggu(Request $request): ?User
    {
        $id = $request->session()->get(self::SESI);

        if (! is_int($id) && ! is_string($id)) {
            return null;
        }

        $peserta = User::find($id);

        /*
         * Peran dan keaktifannya diperiksa ULANG di sini, bukan hanya saat
         * kodenya dikirim: keduanya dapat berubah selama lima menit itu.
         * Akun yang dinonaktifkan staf tidak boleh tetap bisa masuk hanya
         * karena kodenya sudah terlanjur terkirim.
         */
        return $peserta?->role === UserRole::Participant && $peserta->is_active
            ? $peserta
            : null;
    }
}
