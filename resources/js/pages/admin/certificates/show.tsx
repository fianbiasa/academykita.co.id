import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, Download, ExternalLink } from 'lucide-react';
import { useState } from 'react';
import { StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { CERTIFICATE_TONE, layout, surface, text } from '@/lib/theme';
import { download, index, revoke } from '@/routes/admin/certificates';

interface Certificate {
    id: number;
    number: string;
    verificationUrl: string;
    holderName: string;
    holderEmail: string | null;
    schemeName: string;
    typeLabel: string;
    issuerLabel: string;
    status: string;
    statusLabel: string;
    isValid: boolean;
    issuedAt: string;
    validUntil: string | null;
    issuedByName: string | null;
    revokedAt: string | null;
    revocationReason: string | null;
}

function Row({ label, value }: { label: string; value: React.ReactNode }) {
    return (
        <div className="flex flex-wrap justify-between gap-4 border-b px-5 py-3 last:border-0">
            <span className={text.label}>{label}</span>
            <span className="text-sm">{value}</span>
        </div>
    );
}

export default function CertificateShow({
    certificate,
    canRevoke,
}: {
    certificate: Certificate;
    canRevoke: boolean;
}) {
    const [revoking, setRevoking] = useState(false);

    return (
        <>
            <Head title={`Sertifikat ${certificate.number}`} />

            <div className={layout.page}>
                <Flash />

                <Link
                    href={index()}
                    className="inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="size-4" aria-hidden />
                    Kembali ke daftar sertifikat
                </Link>

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className={`${text.pageTitle} font-mono`}>
                            {certificate.number}
                        </h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {certificate.holderName} — {certificate.schemeName}
                        </p>
                    </div>
                    <StatusBadge
                        label={certificate.statusLabel}
                        tone={CERTIFICATE_TONE[certificate.status]}
                    />
                </div>

                <div className={surface.card}>
                    <Row label="Pemegang" value={certificate.holderName} />
                    <Row label="Email" value={certificate.holderEmail ?? '—'} />
                    <Row label="Skema" value={certificate.schemeName} />
                    <Row label="Jenis" value={certificate.typeLabel} />
                    <Row label="Penerbit" value={certificate.issuerLabel} />
                    <Row
                        label="Tanggal terbit"
                        value={formatDate(certificate.issuedAt)}
                    />
                    <Row
                        label="Berlaku sampai"
                        value={
                            certificate.validUntil
                                ? formatDate(certificate.validUntil)
                                : 'Tanpa batas masa berlaku'
                        }
                    />
                    <Row
                        label="Diterbitkan oleh"
                        value={certificate.issuedByName ?? '—'}
                    />
                    <Row
                        label="Tautan verifikasi"
                        value={
                            <a
                                href={certificate.verificationUrl}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center gap-1.5 font-mono text-xs hover:underline"
                            >
                                {certificate.verificationUrl}
                                <ExternalLink
                                    className="size-3.5"
                                    aria-hidden
                                />
                            </a>
                        }
                    />
                </div>

                {certificate.revokedAt && (
                    <div className="rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-200">
                        <p className="font-medium">
                            Dicabut {formatDate(certificate.revokedAt)}
                        </p>
                        <p className="mt-1">{certificate.revocationReason}</p>
                    </div>
                )}

                <div className="flex flex-wrap gap-2">
                    <a
                        href={download(certificate.id).url}
                        className="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90"
                    >
                        <Download className="size-4" aria-hidden />
                        Unduh PDF
                    </a>

                    {canRevoke &&
                        certificate.status !== 'revoked' &&
                        !revoking && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setRevoking(true)}
                            >
                                Cabut Sertifikat
                            </Button>
                        )}
                </div>

                {revoking && (
                    <Form
                        {...revoke.form(certificate.id)}
                        onSuccess={() => setRevoking(false)}
                        className={`${surface.card} space-y-3 p-5`}
                    >
                        {({ processing, errors }) => (
                            <>
                                <h2 className={text.sectionTitle}>
                                    Cabut sertifikat ini
                                </h2>
                                <p className={text.muted}>
                                    Nomor ini tidak dapat dipakai ulang. Halaman
                                    verifikasi publik akan menyatakan sertifikat
                                    tidak berlaku beserta alasan di bawah, dan
                                    lembarannya sudah beredar di tangan
                                    pemegangnya.
                                </p>
                                <textarea
                                    name="reason"
                                    rows={3}
                                    required
                                    minLength={10}
                                    maxLength={250}
                                    placeholder="Alasan pencabutan, minimal 10 karakter"
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                />
                                {errors.reason && (
                                    <p className="text-xs text-rose-600">
                                        {errors.reason}
                                    </p>
                                )}
                                <div className="flex gap-2">
                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        disabled={processing}
                                    >
                                        Cabut Sertifikat
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => setRevoking(false)}
                                    >
                                        Batal
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                )}
            </div>
        </>
    );
}

CertificateShow.layout = (page: React.ReactNode) => (
    <AppLayout>{page}</AppLayout>
);
