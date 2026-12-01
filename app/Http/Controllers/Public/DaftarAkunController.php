<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Actions\BuatAkunPeserta;
use App\Concerns\MendaftarkanPeserta;
use App\Modules\Shared\Services\KodeMasukWhatsApp;
use App\Support\NomorWhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Response;

/**
 * Membuat akun peserta tanpa langsung mendaftar pelatihan.
 *
 * Pintu ini ada untuk orang yang belum menemukan jadwal yang cocok —
 * belum ada batch yang dibuka, atau tanggalnya belum pas. Tanpa pintu ini
 * ia harus menunggu sampai ada jadwal hanya untuk bisa punya akun.
 *
 * Akunnya sama persis dengan yang lahir dari halaman jadwal: tanpa kata
 * sandi, nomornya dibuktikan dengan kode WhatsApp. Langkah bersamanya
 * memang dipakai bersama lewat satu trait — dua pintu dengan aturan
 * berbeda berarti ada akun peserta yang lahir lebih longgar tanpa ada
 * yang menyadarinya.
 *
 * Sesudahnya, mendaftar pelatihan tinggal memilih jadwal dan cara bayar:
 * data dirinya sudah ada dan nomornya sudah terbukti.
 */
class DaftarAkunController
{
    use MendaftarkanPeserta;

    public function __construct(
        private readonly BuatAkunPeserta $akunBaru,
        private readonly KodeMasukWhatsApp $kode,
    ) {}

    protected function kodeMasuk(): KodeMasukWhatsApp
    {
        return $this->kode;
    }

    public function form(Request $request): Response
    {
        $calon = $this->calon($request);

        return inertia('auth/register', [
            'langkah' => $calon === null ? 'data' : 'kode',
            'phoneMasked' => $calon === null
                ? null
                : NomorWhatsApp::samar($calon->phone),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $calon = $this->akunBaru->handle($request->all());

        $this->ingatCalon($request, $calon);
        $this->kirimKode($calon);

        return to_route('register')
            ->with('success', 'Kode verifikasi dikirim ke WhatsApp Anda. Berlaku 5 menit.');
    }

    public function kirimUlang(Request $request): RedirectResponse
    {
        $calon = $this->calon($request);

        if ($calon === null) {
            return to_route('register')
                ->withErrors(['kode' => 'Sesi pendaftaran sudah berakhir. Silakan isi data lagi.']);
        }

        $this->kirimKode($calon);

        return back()->with('success', 'Kode baru dikirim ke WhatsApp Anda.');
    }

    public function kode(Request $request): RedirectResponse
    {
        $calon = $this->calon($request);

        if ($calon === null) {
            return to_route('register')
                ->withErrors(['kode' => 'Sesi pendaftaran sudah berakhir. Silakan isi data lagi.']);
        }

        $request->validate(['kode' => ['required', 'string', 'size:6']]);

        if (! $this->kode->cocok($calon, (string) $request->input('kode'))) {
            return back()->withErrors([
                'kode' => 'Kode salah atau sudah kedaluwarsa. Minta kode baru bila perlu.',
            ]);
        }

        $calon->tandaiNomorTerverifikasi();

        $this->lupakanCalon($request);
        Auth::login($calon);
        $request->session()->regenerate();

        return to_route('peserta.dashboard');
    }
}
