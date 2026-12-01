<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Http\Controllers\Auth;

use App\Modules\Platform\Jobs\SendWhatsApp;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use App\Modules\Shared\Services\KodeMasukWhatsApp;
use App\Support\NomorWhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Kode masuk lewat WhatsApp, pilihan kedua di layar dua faktor.
 *
 * Aplikasi authenticator tetap yang utama. Yang ini ada untuk keadaan
 * ketika authenticator tidak terjangkau — ponsel tertinggal, aplikasi
 * terhapus, atau email yang biasa dipakai memulihkan sedang macet.
 *
 * Hanya Owner dan Staf. Peserta dan mentor tidak memakai dua faktor,
 * dan membuka jalur ini bagi mereka berarti menambah satu pintu masuk
 * tanpa ada yang membutuhkannya.
 */
class KodeWhatsAppController
{
    public function __construct(private readonly KodeMasukWhatsApp $kode) {}

    public function kirim(Request $request): RedirectResponse
    {
        $user = $this->penantang($request);

        if ($user === null) {
            return back()->withErrors(['wa' => 'Sesi masuk sudah berakhir. Silakan masuk lagi.']);
        }

        $nomor = NomorWhatsApp::baku($user->phone);

        if ($nomor === null) {
            return back()->withErrors([
                'wa' => 'Akun ini belum punya nomor WhatsApp. Gunakan aplikasi authenticator atau kode pemulihan.',
            ]);
        }

        $kode = $this->kode->terbitkan($user);

        SendWhatsApp::dispatch(
            to: $nomor,
            text: "Kode masuk Academy KITA: *{$kode}*\n\n"
                .'Berlaku 5 menit. JANGAN berikan kode ini kepada siapa pun, '
                .'termasuk yang mengaku staf KITA.',
            purpose: 'login.otp',
            /*
             * Kunci idempotensinya memuat kodenya sendiri, bukan hanya
             * id pengguna. Meminta kode baru memang HARUS mengirim pesan
             * baru — yang ditangkal kunci ini hanyalah percobaan ulang
             * antrean atas satu permintaan yang sama.
             */
            idempotencyKey: 'login-otp-'.$user->getKey().'-'.substr(hash('sha256', $kode), 0, 16),
            relatedType: $user->getMorphClass(),
            relatedId: $user->getKey(),
        );

        return back()->with('success', 'Kode masuk dikirim ke WhatsApp Anda. Berlaku 5 menit.');
    }

    public function verifikasi(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            ['kode' => ['required', 'string', 'digits:6']],
            [],
            ['kode' => 'kode WhatsApp'],
        );

        $user = $this->penantang($request);

        if ($user === null) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Sesi masuk sudah berakhir. Silakan masuk lagi.']);
        }

        if (! $this->kode->cocok($user, $validated['kode'])) {
            return back()->withErrors(['kode' => 'Kode salah atau sudah kedaluwarsa.']);
        }

        /*
         * Penanda penantang dibuang SEBELUM masuk, dan sesinya diputar
         * ulang. Keduanya wajib: yang pertama supaya kode bekas tidak
         * dapat dipakai lagi, yang kedua menutup pembajakan sesi.
         */
        $request->session()->forget('login.id');
        $request->session()->regenerate();

        Auth::login($user, (bool) $request->session()->pull('login.remember', false));

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Pengguna yang sedang menunggu di layar dua faktor.
     *
     * Dibaca dari `login.id` milik Fortify — bukan dari masukan
     * permintaan. Siapa pun boleh mengetik id pengguna lain; yang
     * menentukan hanyalah siapa yang baru saja lolos pemeriksaan sandi.
     */
    private function penantang(Request $request): ?User
    {
        $id = $request->session()->get('login.id');

        if ($id === null) {
            return null;
        }

        $user = User::find($id);

        if (! $user instanceof User) {
            return null;
        }

        return in_array($user->role, [UserRole::Owner, UserRole::Staff], true)
            ? $user
            : null;
    }
}
