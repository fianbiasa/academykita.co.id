<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Http\Controllers\Public;

use App\Modules\Certification\Models\Certificate;
use App\Modules\Platform\Support\PageMeta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Verifikasi sertifikat untuk umum.
 *
 * Terbuka tanpa login: perusahaan, auditor, dan calon pemberi kerja harus
 * dapat memeriksa selembar sertifikat tanpa punya akun di sini.
 *
 * Yang ditampilkan hanya seperlunya untuk memastikan sebuah sertifikat
 * memang terbit dan masih berlaku. NIK, email, nomor telepon, dan segala
 * data pendaftaran lain tidak pernah ikut — halaman ini dapat diakses
 * siapa pun yang memegang nomornya.
 */
class VerificationController
{
    public function index(): Response
    {
        return inertia('public/verifikasi/index', [
            'seo' => $this->meta(),
        ]);
    }

    /**
     * Pencarian berdasarkan nomor sertifikat.
     */
    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'certificate_number' => ['required', 'string', 'max:60'],
        ], [], ['certificate_number' => 'nomor sertifikat']);

        $certificate = Certificate::query()
            ->where('certificate_number', trim($validated['certificate_number']))
            ->first();

        if ($certificate === null) {
            return back()->withErrors([
                'certificate_number' => 'Nomor sertifikat tidak ditemukan. Periksa kembali penulisannya, termasuk garis miringnya.',
            ])->withInput();
        }

        /*
         * Dialihkan ke URL bertoken, bukan menampilkan hasilnya di sini.
         * Dengan begitu hasil dari pindaian QR dan hasil dari pencarian
         * manual adalah halaman yang sama persis, dan tautannya dapat
         * diteruskan.
         */
        return to_route('certificates.verify', ['token' => $certificate->verification_token]);
    }

    public function show(string $token): Response
    {
        $certificate = Certificate::query()
            ->where('verification_token', $token)
            ->with('scheme:id,name')
            ->first();

        return inertia('public/verifikasi/hasil', [
            'seo' => $this->meta($certificate?->certificate_number),
            'certificate' => $certificate === null ? null : [
                'certificate_number' => $certificate->certificate_number,
                'holder_name' => $certificate->holder_name,
                'scheme_name' => $certificate->scheme_name,
                'type' => $certificate->type->label(),
                'issuer' => $certificate->issuer_name !== null && $certificate->issuer_name !== ''
                    ? $certificate->issuer_name
                    : $certificate->issuer->label(),
                'issued_at' => $certificate->issued_at->toDateString(),
                'valid_until' => $certificate->valid_until?->toDateString(),
                'status' => $certificate->status->label(),
                'is_valid' => $certificate->isValid(),
                'revocation_reason' => $certificate->revocation_reason,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function meta(?string $number = null): array
    {
        return PageMeta::make(
            title: $number === null ? 'Verifikasi Sertifikat' : "Verifikasi Sertifikat {$number}",
            description: 'Periksa keaslian dan masa berlaku sertifikat yang diterbitkan Kompetensi Indonesia Training Academy.',
            breadcrumbs: ['Verifikasi Sertifikat' => route('certificates.verify.form')],
            /*
             * Tidak boleh terindeks. Halaman hasil memuat nama pemegang
             * sertifikat; dibiarkan terbuka, mesin pencari akan menjadikan
             * nama setiap alumni dapat dicari beserta pelatihan yang
             * diikutinya.
             */
            robots: 'noindex, follow',
        );
    }
}
