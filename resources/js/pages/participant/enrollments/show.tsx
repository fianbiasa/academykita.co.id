import { Form, Head, Link, router } from '@inertiajs/react';
import {
    CalendarDays,
    Check,
    CreditCard,
    ExternalLink,
    FileText,
    MapPin,
    Trash2,
    Upload,
} from 'lucide-react';
import { StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { formatDateRange, formatRupiah } from '@/lib/format';
import {
    ENROLLMENT_TONE,
    PAYMENT_TONE,
    REVIEW_TONE,
    layout,
    surface,
    text,
} from '@/lib/theme';
import { material as sessionMaterial } from '@/routes/peserta/sessions';
import { cancel, proceed } from '@/routes/peserta/enrollments';
import {
    destroy as destroyDocument,
    store as storeDocument,
} from '@/routes/peserta/documents';
import { show as showPayment } from '@/routes/peserta/payments';
import { hapus } from '@/lib/kirim';

interface Document {
    id: number;
    type: string;
    typeLabel: string;
    label: string | null;
    originalName: string;
    sizeBytes: number;
    status: string;
    statusLabel: string;
    rejectionReason: string | null;
    url: string;
}

interface SessionRow {
    id: number;
    title: string;
    date: string;
    startTime: string;
    endTime: string;
    type: string;
    mentorName: string | null;
    room: string | null;
    onlineMeetingUrl: string | null;
    description: string | null;
    hasMaterial: boolean;
    attendanceLabel: string | null;
}

interface Props {
    enrollment: {
        registrationNumber: string;
        status: string;
        statusLabel: string;
        price: string;
        discountAmount: string;
        totalAmount: string;
        discountNote: string | null;
        createdAt: string | null;
        batch: {
            code: string;
            schemeName: string;
            schemeSlug: string;
            startDate: string;
            endDate: string;
            locationName: string | null;
            address: string | null;
            deliveryMode: string;
            whatsappGroupUrl: string | null;
        };
        sessions: SessionRow[];
        attendance: { present: number; counted: number; percent: number };
        documents: Document[];
        missingDocuments: { type: string; label: string }[];
        documentsComplete: boolean;
        canCancel: boolean;
        cancelNeedsStaff: boolean;
        payment: {
            invoiceNumber: string;
            status: string;
            statusLabel: string;
            totalAmount: string;
            expiresAt: string | null;
        } | null;
    };
    documentTypes: { value: string; label: string; required: boolean }[];
}

const STEPS = [
    { key: 'documents', label: 'Berkas Persyaratan' },
    { key: 'payment', label: 'Pembayaran' },
    { key: 'verification', label: 'Verifikasi' },
    { key: 'ready', label: 'Siap Mengikuti' },
];

function currentStep(status: string, documentsComplete: boolean): number {
    if (['verified', 'active', 'completed'].includes(status)) {
        return 3;
    }
    if (status === 'paid') {
        return 2;
    }
    if (status === 'pending_payment') {
        return 1;
    }

    return documentsComplete ? 1 : 0;
}

export default function EnrollmentShow({ enrollment, documentTypes }: Props) {
    const step = currentStep(enrollment.status, enrollment.documentsComplete);
    const isCancelled = ['cancelled', 'refunded'].includes(enrollment.status);

    return (
        <>
            <Head title={`Pendaftaran ${enrollment.registrationNumber}`} />

            <div className={layout.page}>
                <Flash />

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p className={text.mono}>
                            {enrollment.registrationNumber}
                        </p>
                        <h1 className={`mt-1 ${text.pageTitle}`}>
                            {enrollment.batch.schemeName}
                        </h1>
                    </div>
                    <StatusBadge
                        label={enrollment.statusLabel}
                        tone={ENROLLMENT_TONE[enrollment.status]}
                    />
                </div>

                {!isCancelled && (
                    <ol className="flex flex-wrap gap-2">
                        {STEPS.map((item, index) => (
                            <li
                                key={item.key}
                                className={
                                    index < step
                                        ? 'flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-xs font-medium text-emerald-800'
                                        : index === step
                                          ? 'flex items-center gap-1.5 rounded-full bg-foreground px-3 py-1 text-xs font-medium text-background'
                                          : 'flex items-center gap-1.5 rounded-full bg-muted px-3 py-1 text-xs text-muted-foreground'
                                }
                            >
                                {index < step && (
                                    <Check className="size-3" aria-hidden />
                                )}
                                {index + 1}. {item.label}
                            </li>
                        ))}
                    </ol>
                )}

                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="space-y-6 lg:col-span-2">
                        <section className={`${surface.card} p-5`}>
                            <h2 className={text.sectionTitle}>
                                Berkas Persyaratan
                            </h2>
                            <p className={`mt-1 ${text.muted}`}>
                                KTP, ijazah terakhir, dan pas foto wajib
                                diunggah. Berkas disimpan terenkripsi dan hanya
                                dapat dibuka oleh Anda serta staf KITA.
                            </p>

                            {enrollment.documents.length > 0 && (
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
                                            {doc.status !== 'approved' && (
                                                <button
                                                    type="button"
                                                    aria-label={`Hapus ${doc.typeLabel}`}
                                                    onClick={() => {
                                                        if (
                                                            confirm(
                                                                `Hapus ${doc.typeLabel}?`,
                                                            )
                                                        ) {
                                                            hapus(
                                                                destroyDocument(
                                                                    doc.id,
                                                                ).url,
                                                            );
                                                        }
                                                    }}
                                                    className="text-muted-foreground hover:text-rose-600"
                                                >
                                                    <Trash2 className="size-4" />
                                                </button>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            )}

                            {enrollment.missingDocuments.length > 0 && (
                                <p className="mt-4 rounded-md bg-amber-100 px-4 py-3 text-sm text-amber-800">
                                    Belum diunggah:{' '}
                                    {enrollment.missingDocuments
                                        .map((d) => d.label)
                                        .join(', ')}
                                </p>
                            )}

                            {!isCancelled &&
                                enrollment.status !== 'verified' && (
                                    <Form
                                        {...storeDocument.form(
                                            enrollment.registrationNumber,
                                        )}
                                        resetOnSuccess
                                        className="mt-5 space-y-4 border-t pt-5"
                                    >
                                        {({ processing, errors }) => (
                                            <>
                                                <div
                                                    className={layout.formGrid}
                                                >
                                                    <div className="grid gap-1.5">
                                                        <Label htmlFor="type">
                                                            Jenis berkas
                                                        </Label>
                                                        <select
                                                            id="type"
                                                            name="type"
                                                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                                        >
                                                            {documentTypes.map(
                                                                (type) => (
                                                                    <option
                                                                        key={
                                                                            type.value
                                                                        }
                                                                        value={
                                                                            type.value
                                                                        }
                                                                    >
                                                                        {
                                                                            type.label
                                                                        }
                                                                        {type.required
                                                                            ? ' (wajib)'
                                                                            : ''}
                                                                    </option>
                                                                ),
                                                            )}
                                                        </select>
                                                        <InputError
                                                            message={
                                                                errors.type
                                                            }
                                                        />
                                                    </div>
                                                    <div className="grid gap-1.5">
                                                        <Label htmlFor="label">
                                                            Nama berkas (untuk
                                                            jenis Lainnya)
                                                        </Label>
                                                        <Input
                                                            id="label"
                                                            name="label"
                                                        />
                                                        <InputError
                                                            message={
                                                                errors.label
                                                            }
                                                        />
                                                    </div>
                                                </div>

                                                <div className="grid gap-1.5">
                                                    <Label htmlFor="file">
                                                        Berkas
                                                    </Label>
                                                    <Input
                                                        id="file"
                                                        name="file"
                                                        type="file"
                                                        accept="application/pdf,image/jpeg,image/png"
                                                        required
                                                    />
                                                    <p className="text-xs text-muted-foreground">
                                                        PDF, JPG, atau PNG.
                                                        Maksimal 5 MB.
                                                    </p>
                                                    <InputError
                                                        message={errors.file}
                                                    />
                                                </div>

                                                <Button
                                                    type="submit"
                                                    disabled={processing}
                                                >
                                                    <Upload
                                                        className="size-4"
                                                        aria-hidden
                                                    />
                                                    Unggah Berkas
                                                </Button>
                                            </>
                                        )}
                                    </Form>
                                )}
                        </section>

                        {enrollment.sessions.length > 0 && (
                            <section className={`${surface.card} p-5`}>
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <h2 className={text.sectionTitle}>
                                        Jadwal Sesi
                                    </h2>
                                    <span className="text-xs text-muted-foreground">
                                        Kehadiran{' '}
                                        {enrollment.attendance.percent}% (
                                        {enrollment.attendance.present}/
                                        {enrollment.attendance.counted})
                                    </span>
                                </div>

                                <ul className="mt-3 divide-y">
                                    {enrollment.sessions.map((session) => (
                                        <li key={session.id} className="py-3">
                                            <div className="flex flex-wrap items-center gap-3">
                                                <span className="w-24 shrink-0 text-xs text-muted-foreground">
                                                    {session.date}
                                                </span>
                                                <span className="min-w-0 flex-1 text-sm font-medium">
                                                    {session.title}
                                                </span>
                                                {session.attendanceLabel && (
                                                    <span className="rounded-full bg-muted px-2 py-0.5 text-xs">
                                                        {
                                                            session.attendanceLabel
                                                        }
                                                    </span>
                                                )}
                                            </div>

                                            <p className="mt-1 text-xs text-muted-foreground">
                                                {session.startTime}–
                                                {session.endTime} ·{' '}
                                                {session.type}
                                                {session.mentorName &&
                                                    ` · ${session.mentorName}`}
                                                {session.room &&
                                                    ` · ${session.room}`}
                                            </p>

                                            {session.description && (
                                                <p className="mt-1 text-xs whitespace-pre-wrap text-muted-foreground">
                                                    {session.description}
                                                </p>
                                            )}

                                            <div className="mt-2 flex flex-wrap gap-3 text-xs">
                                                {session.onlineMeetingUrl && (
                                                    <a
                                                        href={
                                                            session.onlineMeetingUrl
                                                        }
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="hover:underline"
                                                    >
                                                        Tautan meeting
                                                    </a>
                                                )}
                                                {session.hasMaterial && (
                                                    <a
                                                        href={
                                                            sessionMaterial(
                                                                session.id,
                                                            ).url
                                                        }
                                                        className="hover:underline"
                                                    >
                                                        Unduh materi
                                                    </a>
                                                )}
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}

                        <section className={`${surface.card} p-5`}>
                            <h2 className={text.sectionTitle}>
                                Informasi Pelaksanaan
                            </h2>
                            <dl className="mt-4 grid gap-4 sm:grid-cols-2">
                                <div className="flex gap-3">
                                    <CalendarDays
                                        className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                        aria-hidden
                                    />
                                    <div>
                                        <dt className={text.label}>Tanggal</dt>
                                        <dd className="text-sm">
                                            {formatDateRange(
                                                enrollment.batch.startDate,
                                                enrollment.batch.endDate,
                                            )}
                                        </dd>
                                    </div>
                                </div>
                                <div className="flex gap-3">
                                    <MapPin
                                        className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                        aria-hidden
                                    />
                                    <div>
                                        <dt className={text.label}>Lokasi</dt>
                                        <dd className="text-sm">
                                            {enrollment.batch.locationName ??
                                                'Daring'}
                                        </dd>
                                        {enrollment.batch.address && (
                                            <dd className="mt-0.5 text-xs text-muted-foreground">
                                                {enrollment.batch.address}
                                            </dd>
                                        )}
                                    </div>
                                </div>
                            </dl>

                            {/*
                                Hanya muncul bagi peserta yang sudah
                                membayar, dan hanya bila panitia sudah
                                mengisi tautannya. Pesan WhatsApp kabar
                                lunas memuat tautan yang sama — halaman
                                ini jaringnya, untuk pesan yang terhapus
                                atau tidak pernah terbaca.
                            */}
                            {enrollment.batch.whatsappGroupUrl && (
                                <div
                                    className={`${surface.highlight} mt-4 flex flex-wrap items-center justify-between gap-3 p-4`}
                                >
                                    <div>
                                        <p className="text-sm font-semibold text-ds-ink">
                                            Grup WhatsApp angkatan
                                        </p>
                                        <p className="mt-0.5 text-[13px] text-ds-ink-soft">
                                            Informasi pelaksanaan dan
                                            pengumuman panitia dibagikan di
                                            sini.
                                        </p>
                                    </div>
                                    <Button asChild size="sm">
                                        <a
                                            href={
                                                enrollment.batch
                                                    .whatsappGroupUrl
                                            }
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            Gabung grup
                                            <ExternalLink
                                                className="size-4"
                                                aria-hidden
                                            />
                                        </a>
                                    </Button>
                                </div>
                            )}
                        </section>
                    </div>

                    <aside className="space-y-4">
                        <div className={`${surface.card} p-5`}>
                            <h2 className={text.sectionTitle}>Rincian Biaya</h2>
                            <dl className="mt-4 space-y-2 text-sm">
                                <div className="flex justify-between">
                                    <dt className="text-muted-foreground">
                                        Biaya pelatihan
                                    </dt>
                                    <dd>{formatRupiah(enrollment.price)}</dd>
                                </div>
                                {Number(enrollment.discountAmount) > 0 && (
                                    <div className="flex justify-between">
                                        <dt className="text-muted-foreground">
                                            {enrollment.discountNote ??
                                                'Diskon'}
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

                            {enrollment.payment ? (
                                <div className="mt-5 space-y-3">
                                    <div className="flex items-center justify-between">
                                        <span className={text.mono}>
                                            {enrollment.payment.invoiceNumber}
                                        </span>
                                        <StatusBadge
                                            label={
                                                enrollment.payment.statusLabel
                                            }
                                            tone={
                                                PAYMENT_TONE[
                                                    enrollment.payment.status
                                                ]
                                            }
                                        />
                                    </div>
                                    <Button asChild className="w-full">
                                        <Link
                                            href={showPayment(
                                                enrollment.payment
                                                    .invoiceNumber,
                                            )}
                                        >
                                            <CreditCard
                                                className="size-4"
                                                aria-hidden
                                            />
                                            Lihat Tagihan
                                        </Link>
                                    </Button>
                                </div>
                            ) : (
                                !isCancelled && (
                                    <div className="mt-5">
                                        <Button
                                            className="w-full"
                                            disabled={
                                                !enrollment.documentsComplete
                                            }
                                            onClick={() =>
                                                router.post(
                                                    proceed(
                                                        enrollment.registrationNumber,
                                                    ).url,
                                                )
                                            }
                                        >
                                            <CreditCard
                                                className="size-4"
                                                aria-hidden
                                            />
                                            Lanjut ke Pembayaran
                                        </Button>
                                        {!enrollment.documentsComplete && (
                                            <p className="mt-2 text-xs text-muted-foreground">
                                                Lengkapi berkas wajib terlebih
                                                dahulu.
                                            </p>
                                        )}
                                    </div>
                                )
                            )}
                        </div>

                        {enrollment.canCancel && (
                            <button
                                type="button"
                                onClick={() => {
                                    if (
                                        confirm(
                                            'Batalkan pendaftaran ini? Kursi Anda akan dilepaskan.',
                                        )
                                    ) {
                                        hapus(
                                            cancel(
                                                enrollment.registrationNumber,
                                            ).url,
                                        );
                                    }
                                }}
                                className="w-full text-center text-sm text-rose-600 hover:underline"
                            >
                                Batalkan pendaftaran
                            </button>
                        )}

                        {enrollment.cancelNeedsStaff && (
                            <p className="text-center text-xs text-muted-foreground">
                                Pendaftaran yang sudah dibayar hanya dapat
                                dibatalkan oleh staf. Hubungi kami lebih dahulu
                                untuk membicarakan biayanya.
                            </p>
                        )}
                    </aside>
                </div>
            </div>
        </>
    );
}

EnrollmentShow.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/peserta' },
            { title: 'Pelatihan Saya', href: '/peserta/pendaftaran' },
        ]}
    >
        {page}
    </AppLayout>
);
