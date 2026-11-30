<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Http\Controllers\Admin;

use App\Modules\Certification\Actions\RevokeCertificate;
use App\Modules\Certification\Enums\CertificateStatus;
use App\Modules\Certification\Enums\CertificateType;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Services\CertificatePdfRenderer;
use App\Modules\Platform\Contracts\ActivityRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CertificateController
{
    public function __construct(private readonly ActivityRecorder $audit) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Certificate::class);

        $filters = $request->validate([
            'status' => ['nullable', 'string', 'max:20'],
            'tipe' => ['nullable', 'string', 'max:20'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        return inertia('admin/certificates/index', [
            'certificates' => Certificate::query()
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->when($filters['tipe'] ?? null, fn ($q, $type) => $q->where('type', $type))
                ->when($filters['cari'] ?? null, fn ($q, $term) => $q->where(
                    fn ($w) => $w->where('certificate_number', 'like', cari_like($term))
                        ->orWhere('holder_name', 'like', cari_like($term)),
                ))
                ->latest('issued_at')
                ->latest('id')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Certificate $c): array => [
                    'id' => $c->getKey(),
                    'number' => $c->certificate_number,
                    'holderName' => $c->holder_name,
                    'schemeName' => $c->scheme_name,
                    'typeLabel' => $c->type->label(),
                    'status' => $c->status->value,
                    'statusLabel' => $c->status->label(),
                    'issuedAt' => $c->issued_at->toDateString(),
                    'validUntil' => $c->valid_until?->toDateString(),
                    'isValid' => $c->isValid(),
                ]),
            'statuses' => array_map(
                fn (CertificateStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
                CertificateStatus::cases(),
            ),
            'types' => array_map(
                fn (CertificateType $t): array => ['value' => $t->value, 'label' => $t->label()],
                CertificateType::cases(),
            ),
            'filters' => $filters,
            'counts' => [
                'issued' => Certificate::where('status', CertificateStatus::Issued->value)->count(),
                'revoked' => Certificate::where('status', CertificateStatus::Revoked->value)->count(),
                'expired' => Certificate::where('status', CertificateStatus::Expired->value)->count(),
            ],
        ]);
    }

    public function show(Certificate $certificate): Response
    {
        Gate::authorize('view', $certificate);

        $certificate->load(['holder:id,name,email', 'issuedBy:id,name']);

        return inertia('admin/certificates/show', [
            'certificate' => [
                'id' => $certificate->getKey(),
                'number' => $certificate->certificate_number,
                'verificationUrl' => route('certificates.verify', [
                    'token' => $certificate->verification_token,
                ]),
                'holderName' => $certificate->holder_name,
                'holderEmail' => $certificate->holder?->email,
                'schemeName' => $certificate->scheme_name,
                'typeLabel' => $certificate->type->label(),
                'issuerLabel' => $certificate->issuer_name !== null && $certificate->issuer_name !== ''
                    ? $certificate->issuer_name
                    : $certificate->issuer->label(),
                'status' => $certificate->status->value,
                'statusLabel' => $certificate->status->label(),
                'isValid' => $certificate->isValid(),
                'issuedAt' => $certificate->issued_at->toDateString(),
                'validUntil' => $certificate->valid_until?->toDateString(),
                'issuedByName' => $certificate->issuedBy?->name,
                'revokedAt' => $certificate->revoked_at?->toDateTimeString(),
                'revocationReason' => $certificate->revocation_reason,
            ],
            'canRevoke' => Gate::allows('revoke', $certificate),
        ]);
    }

    /**
     * Berkasnya dibuat ulang bila belum ada.
     *
     * Pembuatan PDF berjalan di antrean saat sertifikat terbit, dan antrean
     * dapat gagal. Tanpa jalan mundur ini, staf menghadapi tombol unduh
     * yang tidak melakukan apa-apa dan tidak punya cara memperbaikinya.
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

    public function revoke(Request $request, Certificate $certificate, RevokeCertificate $revoke): RedirectResponse
    {
        Gate::authorize('revoke', $certificate);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:250'],
        ], [
            'reason.min' => 'Tuliskan alasan pencabutan selengkapnya, minimal 10 karakter.',
        ], ['reason' => 'alasan pencabutan']);

        if ($certificate->status === CertificateStatus::Revoked) {
            return back()->withErrors(['reason' => 'Sertifikat ini sudah dicabut.']);
        }

        $revoke->handle($certificate, $validated['reason']);

        $this->audit->record(
            action: 'certificate.revoked',
            subject: $certificate,
            description: "Sertifikat {$certificate->certificate_number} dicabut.",
            properties: [
                'certificate_number' => $certificate->certificate_number,
                'holder_name' => $certificate->holder_name,
                'reason' => $validated['reason'],
            ],
        );

        return back()->with('success', 'Sertifikat dicabut. Halaman verifikasi publik kini menyatakannya tidak berlaku.');
    }
}
