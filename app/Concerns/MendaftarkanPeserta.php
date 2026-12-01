<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Concerns;

use App\Modules\Platform\Jobs\SendWhatsApp;
use App\Modules\Shared\Models\User;
use App\Modules\Shared\Services\KodeMasukWhatsApp;
use App\Support\NomorWhatsApp;
use Illuminate\Http\Request;

/**
 * Langkah bersama dua pintu pendaftaran peserta.
 *
 * Ada dua: dari halaman jadwal pelatihan, dan dari halaman daftar biasa
 * bagi yang ingin punya akun dulu sebelum ada jadwal yang cocok. Keduanya
 * membuat akun yang sama dan membuktikan nomornya dengan cara yang sama —
 * dan justru itu yang berbahaya bila disalin dua kali. Aturan yang
 * berbeda di satu pintu berarti ada akun peserta yang lahir dengan syarat
 * lebih longgar, tanpa ada yang menyadarinya.
 */
trait MendaftarkanPeserta
{
    /**
     * Akun yang sudah dibuat tetapi nomornya belum terbukti.
     *
     * Di sesi, bukan di formulir: id yang dapat diketik sendiri berarti
     * siapa pun dapat menebak id orang lain lalu mencoba kodenya.
     */
    private const SESI_CALON = 'pendaftaran.calon_id';

    abstract protected function kodeMasuk(): KodeMasukWhatsApp;

    protected function kirimKode(User $calon): void
    {
        $kode = $this->kodeMasuk()->terbitkan($calon);

        SendWhatsApp::dispatch(
            to: (string) NomorWhatsApp::baku($calon->phone),
            text: "Kode pendaftaran Academy KITA: *{$kode}*\n\n"
                .'Berlaku 5 menit. JANGAN berikan kode ini kepada siapa pun, '
                .'termasuk yang mengaku staf KITA.',
            purpose: 'enrollment.otp',
            /*
             * Kunci idempotensinya memuat kodenya sendiri. Meminta kode
             * baru memang HARUS mengirim pesan baru; yang ditangkal kunci
             * ini hanyalah percobaan ulang antrean atas satu permintaan.
             */
            idempotencyKey: 'daftar-otp-'.$calon->getKey().'-'.substr(hash('sha256', $kode), 0, 16),
            relatedType: $calon->getMorphClass(),
            relatedId: $calon->getKey(),
        );
    }

    protected function calon(Request $request): ?User
    {
        $id = $request->session()->get(self::SESI_CALON);

        if (! is_int($id) && ! is_string($id)) {
            return null;
        }

        $calon = User::find($id);

        // Nomor yang sudah terbukti berarti langkahnya sudah lewat.
        return $calon?->phone_verified_at === null ? $calon : null;
    }

    protected function ingatCalon(Request $request, User $calon): void
    {
        $request->session()->put(self::SESI_CALON, $calon->getKey());
    }

    protected function lupakanCalon(Request $request): void
    {
        $request->session()->forget(self::SESI_CALON);
    }
}
