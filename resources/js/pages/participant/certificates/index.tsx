import { Head } from '@inertiajs/react';
import { Download, ExternalLink } from 'lucide-react';
import { StatusBadge } from '@/components/admin/data-table';
import { EmptyState } from '@/components/public/empty-state';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { CERTIFICATE_TONE, layout, surface, text } from '@/lib/theme';
import { download } from '@/routes/peserta/certificates';

interface Row {
    id: number;
    number: string;
    schemeName: string;
    typeLabel: string;
    issuerLabel: string;
    issuedAt: string;
    validUntil: string | null;
    status: string;
    statusLabel: string;
    isValid: boolean;
    verificationUrl: string;
}

export default function ParticipantCertificates({
    certificates,
}: {
    certificates: Row[];
}) {
    return (
        <>
            <Head title="Sertifikat Saya" />

            <div className={layout.page}>
                <div>
                    <h1 className={text.pageTitle}>Sertifikat Saya</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Tautan verifikasi di bawah dapat Anda bagikan kepada
                        perusahaan atau auditor tanpa mereka perlu membuat akun.
                    </p>
                </div>

                {certificates.length === 0 ? (
                    <EmptyState
                        title="Belum ada sertifikat"
                        description="Sertifikat terbit setelah pelatihan selesai, kehadiran terpenuhi, dan hasil asesmen dinyatakan kompeten."
                    />
                ) : (
                    <div className="grid gap-4">
                        {certificates.map((certificate) => (
                            <div
                                key={certificate.id}
                                className={`${surface.card} p-5`}
                            >
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <h2 className={text.sectionTitle}>
                                            {certificate.schemeName}
                                        </h2>
                                        <p className="mt-1 font-mono text-xs text-muted-foreground">
                                            {certificate.number}
                                        </p>
                                    </div>
                                    <StatusBadge
                                        label={certificate.statusLabel}
                                        tone={
                                            CERTIFICATE_TONE[certificate.status]
                                        }
                                    />
                                </div>

                                <dl className="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                                    <div>
                                        <dt className={text.label}>Jenis</dt>
                                        <dd>{certificate.typeLabel}</dd>
                                    </div>
                                    <div>
                                        <dt className={text.label}>Penerbit</dt>
                                        <dd>{certificate.issuerLabel}</dd>
                                    </div>
                                    <div>
                                        <dt className={text.label}>
                                            Masa berlaku
                                        </dt>
                                        <dd>
                                            {formatDate(certificate.issuedAt)}
                                            {certificate.validUntil
                                                ? ` – ${formatDate(certificate.validUntil)}`
                                                : ' – tanpa batas'}
                                        </dd>
                                    </div>
                                </dl>

                                <div className="mt-5 flex flex-wrap gap-2">
                                    <a
                                        href={download(certificate.id).url}
                                        className="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90"
                                    >
                                        <Download
                                            className="size-4"
                                            aria-hidden
                                        />
                                        Unduh PDF
                                    </a>
                                    <a
                                        href={certificate.verificationUrl}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-2 rounded-md border px-4 py-2 text-sm font-medium transition-colors hover:bg-muted"
                                    >
                                        <ExternalLink
                                            className="size-4"
                                            aria-hidden
                                        />
                                        Halaman Verifikasi
                                    </a>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

ParticipantCertificates.layout = (page: React.ReactNode) => (
    <AppLayout>{page}</AppLayout>
);
