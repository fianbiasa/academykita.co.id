import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import {
    CheckCircle2,
    Download,
    ExternalLink,
    FileText,
    MailWarning,
} from 'lucide-react';
import { StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatDateRange, formatRupiah } from '@/lib/format';
import {
    ENROLLMENT_TONE,
    PAYMENT_TONE,
    REVIEW_TONE,
    layout,
    surface,
    text,
} from '@/lib/theme';
import {
    cancel,
    exportMethod,
    index,
    verify,
} from '@/routes/admin/enrollments';
import { index as documentsIndex } from '@/routes/admin/documents';

interface Document {
    id: number;
    typeLabel: string;
    label: string | null;
    originalName: string;
    sizeBytes: number;
    isImage: boolean;
    status: string;
    statusLabel: string;
    rejectionReason: string | null;
    reviewerName: string | null;
    reviewedAt: string | null;
    url: string;
}

interface Props {
    enrollment: {
        registrationNumber: string;
        status: string;
        statusLabel: string;
        sourceLabel: string;
        price: string;
        discountAmount: string;
        totalAmount: string;
        notes: string | null;
        createdAt: string | null;
        verifiedAt: string | null;
        verifierName: string | null;
        canVerify: boolean;
        allDocumentsApproved: boolean;
        participant: {
            name: string;
            email: string;
            phone: string | null;
            birthPlace: string | null;
            birthDate: string | null;
            city: string | null;
            companyName: string | null;
            jobTitle: string | null;
        };
        batch: {
            id: number;
            code: string;
            schemeName: string;
            startDate: string;
            endDate: string;
            locationName: string | null;
        };
        documents: Document[];
        payment: {
            invoiceNumber: string;
            status: string;
            statusLabel: string;
            totalAmount: string;
            paidAt: string | null;
        } | null;
        emailIssues: {
            purpose: string | null;
            statusLabel: string;
            reason: string | null;
            occurredAt: string | null;
        }[];
    };
}

const EMAIL_PURPOSE_LABEL: Record<string, string> = {
    'enrollment.created': 'Pendaftaran diterima',
    'document.reviewed': 'Hasil verifikasi berkas',
    'payment.verified': 'Pembayaran terverifikasi',
    'enrollment.verified': 'Pendaftaran terverifikasi',
};

export default function EnrollmentAdminShow({ enrollment }: Props) {
    const [cancelling, setCancelling] = useState(false);
    const isFinal = ['completed', 'cancelled', 'refunded'].includes(
        enrollment.status,
    );

    return (
        <>
            <Head title={`Pendaftaran ${enrollment.registrationNumber}`} />

            <div className={layout.page}>
                <Flash />

                {enrollment.emailIssues.length > 0 && (
                    <div className="rounded-lg border border-amber-300 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950/40">
                        <div className="flex items-center gap-2">
                            <MailWarning
                                className="size-4 text-amber-700 dark:text-amber-400"
                                aria-hidden
                            />
                            <p className="text-sm font-semibold text-amber-900 dark:text-amber-200">
                                Pemberitahuan email tidak sampai
                            </p>
                        </div>
                        <p className="mt-1 text-sm text-amber-800 dark:text-amber-300">
                            Hubungi peserta lewat telepon dan perbaiki alamat
                            emailnya.
                        </p>
                        <ul className="mt-3 space-y-1.5">
                            {enrollment.emailIssues.map((issue, i) => (
                                <li
                                    key={i}
                                    className="text-sm text-amber-900 dark:text-amber-200"
                                >
                                    <span className="font-medium">
                                        {(issue.purpose &&
                                            EMAIL_PURPOSE_LABEL[
                                                issue.purpose
                                            ]) ??
                                            issue.purpose ??
                                            'Email'}
                                    </span>
                                    {' — '}
                                    {issue.statusLabel}
                                    {issue.occurredAt &&
                                        ` · ${formatDate(issue.occurredAt)}`}
                                    {issue.reason && (
                                        <span className="block text-xs opacity-80">
                                            {issue.reason}
                                        </span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </div>
                )}

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p className={text.mono}>
                            {enrollment.registrationNumber}
                        </p>
                        <h1 className={`mt-1 ${text.pageTitle}`}>
                            {enrollment.participant.name}
                        </h1>
                        <p className={text.muted}>
                            {enrollment.batch.schemeName} ·{' '}
                            {enrollment.batch.code}
                        </p>
                    </div>
                    <StatusBadge
                        label={enrollment.statusLabel}
                        tone={ENROLLMENT_TONE[enrollment.status]}
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="space-y-6 lg:col-span-2">
                        <section className={`${surface.card} p-5`}>
                            <h2 className={text.sectionTitle}>Data Peserta</h2>
                            <dl className="mt-4 grid gap-4 sm:grid-cols-2">
                                {[
                                    ['Email', enrollment.participant.email],
                                    ['Telepon', enrollment.participant.phone],
                                    [
                                        'Tempat, tanggal lahir',
                                        [
                                            enrollment.participant.birthPlace,
                                            enrollment.participant.birthDate
                                                ? formatDate(
                                                      enrollment.participant
                                                          .birthDate,
                                                  )
                                                : null,
                                        ]
                                            .filter(Boolean)
                                            .join(', ') || null,
                                    ],
                                    ['Kota', enrollment.participant.city],
                                    [
                                        'Perusahaan',
                                        enrollment.participant.companyName,
                                    ],
                                    [
                                        'Jabatan',
                                        enrollment.participant.jobTitle,
                                    ],
                                ].map(([label, value]) => (
                                    <div key={label as string}>
                                        <dt className={text.label}>{label}</dt>
                                        <dd className="mt-0.5 text-sm">
                                            {(value as string | null) ?? '—'}
                                        </dd>
                                    </div>
                                ))}
                            </dl>

                            <p className="mt-5 border-t pt-4 text-xs text-muted-foreground">
                                NIK tidak ditampilkan di halaman ini. Verifikasi
                                identitas dilakukan lewat pindaian KTP di bawah.
                            </p>
                        </section>

                        <section className={`${surface.card} p-5`}>
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <h2 className={text.sectionTitle}>
                                    Berkas Persyaratan
                                </h2>
                                <Link
                                    href={documentsIndex()}
                                    className="text-sm text-muted-foreground hover:underline"
                                >
                                    Buka antrean verifikasi →
                                </Link>
                            </div>

                            {enrollment.documents.length > 0 ? (
                                <ul className="mt-4 divide-y rounded-lg border">
                                    {enrollment.documents.map((doc) => (
                                        <li
                                            key={doc.id}
                                            className="flex flex-wrap items-center gap-3 px-4 py-3"
                                        >
                                            <FileText
                                                className="size-4 shrink-0 text-muted-foreground"
                                                aria-hidden
                                            />
                                            <div className="min-w-0 flex-1">
                                                <p className="text-sm font-medium">
                                                    {doc.label ?? doc.typeLabel}
                                                </p>
                                                <p className="truncate text-xs text-muted-foreground">
                                                    {doc.originalName} ·{' '}
                                                    {Math.round(
                                                        doc.sizeBytes / 1024,
                                                    )}{' '}
                                                    KB
                                                    {doc.reviewerName &&
                                                        ` · ${doc.reviewerName}`}
                                                </p>
                                                {doc.rejectionReason && (
                                                    <p className="mt-1 text-xs text-rose-600">
                                                        {doc.rejectionReason}
                                                    </p>
                                                )}
                                            </div>
                                            <StatusBadge
                                                label={doc.statusLabel}
                                                tone={REVIEW_TONE[doc.status]}
                                            />
                                            <a
                                                href={doc.url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                aria-label={`Buka ${doc.typeLabel}`}
                                                className="text-muted-foreground hover:text-foreground"
                                            >
                                                <ExternalLink className="size-4" />
                                            </a>
                                        </li>
                                    ))}
                                </ul>
                            ) : (
                                <p className={`mt-3 ${text.muted}`}>
                                    Peserta belum mengunggah berkas apa pun.
                                </p>
                            )}
                        </section>
                    </div>

                    <aside className="space-y-4">
                        <div className={`${surface.card} p-5`}>
                            <h2 className={text.sectionTitle}>Jadwal</h2>
                            <dl className="mt-3 space-y-2 text-sm">
                                <div>
                                    <dt className={text.label}>Tanggal</dt>
                                    <dd>
                                        {formatDateRange(
                                            enrollment.batch.startDate,
                                            enrollment.batch.endDate,
                                        )}
                                    </dd>
                                </div>
                                <div>
                                    <dt className={text.label}>Lokasi</dt>
                                    <dd>
                                        {enrollment.batch.locationName ??
                                            'Daring'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className={text.label}>
                                        Sumber pendaftaran
                                    </dt>
                                    <dd>{enrollment.sourceLabel}</dd>
                                </div>
                            </dl>
                        </div>

                        <div className={`${surface.card} p-5`}>
                            <h2 className={text.sectionTitle}>Tagihan</h2>
                            <dl className="mt-3 space-y-2 text-sm">
                                <div className="flex justify-between">
                                    <dt className="text-muted-foreground">
                                        Biaya
                                    </dt>
                                    <dd>{formatRupiah(enrollment.price)}</dd>
                                </div>
                                {Number(enrollment.discountAmount) > 0 && (
                                    <div className="flex justify-between">
                                        <dt className="text-muted-foreground">
                                            Diskon
                                        </dt>
                                        <dd>
                                            -
                                            {formatRupiah(
                                                enrollment.discountAmount,
                                            )}
                                        </dd>
                                    </div>
                                )}
                                <div className="flex justify-between border-t pt-2 font-semibold">
                                    <dt>Total</dt>
                                    <dd>
                                        {formatRupiah(enrollment.totalAmount)}
                                    </dd>
                                </div>
                            </dl>

                            {enrollment.payment && (
                                <div className="mt-4 flex items-center justify-between border-t pt-4">
                                    <span className={text.mono}>
                                        {enrollment.payment.invoiceNumber}
                                    </span>
                                    <StatusBadge
                                        label={enrollment.payment.statusLabel}
                                        tone={
                                            PAYMENT_TONE[
                                                enrollment.payment.status
                                            ]
                                        }
                                    />
                                </div>
                            )}
                        </div>

                        <div className={`${surface.card} p-5`}>
                            <h2 className={text.sectionTitle}>Tindakan</h2>

                            {enrollment.verifiedAt ? (
                                <p className="mt-3 flex items-start gap-2 text-sm text-emerald-700 dark:text-emerald-400">
                                    <CheckCircle2
                                        className="mt-0.5 size-4 shrink-0"
                                        aria-hidden
                                    />
                                    Terverifikasi {enrollment.verifiedAt}
                                    {enrollment.verifierName &&
                                        ` oleh ${enrollment.verifierName}`}
                                </p>
                            ) : (
                                <Form
                                    {...verify.form(
                                        enrollment.registrationNumber,
                                    )}
                                    className="mt-3"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <Button
                                                type="submit"
                                                className="w-full"
                                                disabled={
                                                    processing ||
                                                    !enrollment.canVerify
                                                }
                                            >
                                                Verifikasi Pendaftaran
                                            </Button>
                                            {!enrollment.allDocumentsApproved && (
                                                <p className="mt-2 text-xs text-muted-foreground">
                                                    Seluruh berkas wajib harus
                                                    disetujui dahulu.
                                                </p>
                                            )}
                                            {enrollment.allDocumentsApproved &&
                                                !enrollment.canVerify && (
                                                    <p className="mt-2 text-xs text-muted-foreground">
                                                        Menunggu pembayaran
                                                        lunas.
                                                    </p>
                                                )}
                                            {errors.verify && (
                                                <p className="mt-2 text-xs text-rose-600">
                                                    {errors.verify}
                                                </p>
                                            )}
                                        </>
                                    )}
                                </Form>
                            )}

                            <a
                                href={exportMethod(enrollment.batch.id).url}
                                className="mt-3 flex items-center justify-center gap-2 rounded-md border px-4 py-2 text-sm hover:border-foreground/25"
                            >
                                <Download className="size-4" aria-hidden />
                                Ekspor peserta batch
                            </a>

                            {!isFinal && (
                                <div className="mt-4 border-t pt-4">
                                    {cancelling ? (
                                        <Form
                                            {...cancel.form(
                                                enrollment.registrationNumber,
                                            )}
                                            onSuccess={() =>
                                                setCancelling(false)
                                            }
                                            className="space-y-2"
                                        >
                                            {({ processing, errors }) => (
                                                <>
                                                    <textarea
                                                        name="reason"
                                                        rows={2}
                                                        required
                                                        placeholder="Alasan pembatalan"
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
                                                            size="sm"
                                                            variant="destructive"
                                                            disabled={
                                                                processing
                                                            }
                                                        >
                                                            Batalkan
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                setCancelling(
                                                                    false,
                                                                )
                                                            }
                                                        >
                                                            Tutup
                                                        </Button>
                                                    </div>
                                                </>
                                            )}
                                        </Form>
                                    ) : (
                                        <button
                                            type="button"
                                            onClick={() => setCancelling(true)}
                                            className="w-full text-center text-sm text-rose-600 hover:underline"
                                        >
                                            Batalkan pendaftaran
                                        </button>
                                    )}
                                </div>
                            )}
                        </div>

                        <Link
                            href={index()}
                            className="block text-center text-sm text-muted-foreground hover:underline"
                        >
                            ← Kembali ke daftar
                        </Link>
                    </aside>
                </div>
            </div>
        </>
    );
}

EnrollmentAdminShow.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Pendaftaran', href: '/admin/pendaftaran' },
        ]}
    >
        {page}
    </AppLayout>
);
