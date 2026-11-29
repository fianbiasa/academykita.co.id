<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Http\Controllers\Participant;

use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Services\CertificatePdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CertificateController
{
    public function index(Request $request): Response
    {
        return inertia('participant/certificates/index', [
            'certificates' => Certificate::query()
                ->where('user_id', $request->user()->getKey())
                ->latest('issued_at')
                ->latest('id')
                ->get()
                ->map(fn (Certificate $c): array => [
                    'id' => $c->getKey(),
                    'number' => $c->certificate_number,
                    'schemeName' => $c->scheme_name,
                    'typeLabel' => $c->type->label(),
                    'issuerLabel' => $c->issuer_name !== null && $c->issuer_name !== ''
                        ? $c->issuer_name
                        : $c->issuer->label(),
                    'issuedAt' => $c->issued_at->toDateString(),
                    'validUntil' => $c->valid_until?->toDateString(),
                    'status' => $c->status->value,
                    'statusLabel' => $c->status->label(),
                    'isValid' => $c->isValid(),
                    'verificationUrl' => route('certificates.verify', [
                        'token' => $c->verification_token,
                    ]),
                ])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Sertifikat yang dicabut tetap dapat diunduh pemegangnya — berkasnya
     * sendiri menyatakan statusnya, dan menyembunyikannya hanya membuat
     * peserta mengira sistemnya rusak.
     */
    public function download(Certificate $certificate, CertificatePdfRenderer $renderer): HttpResponse
    {
        Gate::authorize('download', $certificate);

        return response($renderer->render($certificate), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$renderer->downloadName($certificate).'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
