import { Head, router } from '@inertiajs/react';
import { ExternalLink, FileText } from 'lucide-react';
import { StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { ReviewActions } from '@/components/admin/review-actions';
import { EmptyState } from '@/components/public/empty-state';
import { Pagination } from '@/components/public/pagination';
import AppLayout from '@/layouts/app-layout';
import { REVIEW_TONE, layout, surface, text } from '@/lib/theme';
import { approve, index, reject } from '@/routes/admin/documents';
import type { Paginated } from '@/types/public';

interface Row {
    id: number;
    registrationNumber: string;
    participantName: string;
    batchCode: string;
    typeLabel: string;
    label: string | null;
    originalName: string;
    sizeBytes: number;
    isImage: boolean;
    status: string;
    statusLabel: string;
    rejectionReason: string | null;
    reviewerName: string | null;
    uploadedAt: string | null;
    url: string;
}

export default function DocumentReview({
    documents,
    statuses,
    filters,
    pendingCount,
}: {
    documents: Paginated<Row>;
    statuses: { value: string; label: string }[];
    filters: { status: string };
    pendingCount: number;
}) {
    return (
        <>
            <Head title="Verifikasi Berkas" />

            <div className={layout.page}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={text.pageTitle}>Verifikasi Berkas</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {pendingCount} berkas menunggu tinjauan
                        </p>
                    </div>

                    <select
                        value={filters.status}
                        onChange={(event) =>
                            router.get(
                                index().url,
                                { status: event.target.value },
                                { preserveState: true },
                            )
                        }
                        aria-label="Saring berdasarkan status"
                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        {statuses.map((status) => (
                            <option key={status.value} value={status.value}>
                                {status.label}
                            </option>
                        ))}
                    </select>
                </div>

                {documents.data.length > 0 ? (
                    <div className="grid gap-4">
                        {documents.data.map((doc) => (
                            <div key={doc.id} className={`${surface.card} p-5`}>
                                <div className="flex flex-wrap items-start justify-between gap-4">
                                    <div className="min-w-0">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className={text.mono}>
                                                {doc.registrationNumber}
                                            </span>
                                            <StatusBadge
                                                label={doc.statusLabel}
                                                tone={REVIEW_TONE[doc.status]}
                                            />
                                        </div>
                                        <p className="mt-1.5 text-sm font-semibold">
                                            {doc.participantName}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {doc.batchCode} · diunggah{' '}
                                            {doc.uploadedAt}
                                        </p>
                                    </div>

                                    <a
                                        href={doc.url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="flex items-center gap-2 rounded-md border px-3 py-2 text-sm hover:border-foreground/25"
                                    >
                                        <FileText
                                            className="size-4"
                                            aria-hidden
                                        />
                                        {doc.label ?? doc.typeLabel}
                                        <ExternalLink
                                            className="size-3.5 text-muted-foreground"
                                            aria-hidden
                                        />
                                    </a>
                                </div>

                                {doc.isImage && (
                                    /* Pratinjau gambar langsung di antrean agar staf
                                       tidak perlu membuka tab baru untuk tiap berkas. */
                                    <a
                                        href={doc.url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <img
                                            src={doc.url}
                                            alt={`Pratinjau ${doc.typeLabel}`}
                                            loading="lazy"
                                            className="mt-4 max-h-64 rounded-lg border object-contain"
                                        />
                                    </a>
                                )}

                                {doc.rejectionReason && (
                                    <p className="mt-3 rounded-md bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:bg-rose-950 dark:text-rose-300">
                                        Ditolak: {doc.rejectionReason}
                                        {doc.reviewerName &&
                                            ` — ${doc.reviewerName}`}
                                    </p>
                                )}

                                {doc.status === 'pending' && (
                                    <div className="mt-4 border-t pt-4">
                                        <ReviewActions
                                            approveForm={approve.form(doc.id)}
                                            rejectForm={reject.form(doc.id)}
                                            rejectHint="Alasan ini dikirim ke peserta agar mereka tahu apa yang harus diperbaiki."
                                        />
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>
                ) : (
                    <EmptyState
                        title="Tidak ada berkas pada status ini"
                        description="Antrean verifikasi sedang kosong."
                    />
                )}

                <Pagination meta={documents} />
            </div>
        </>
    );
}

DocumentReview.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Verifikasi Berkas', href: '/admin/berkas' },
        ]}
    >
        {page}
    </AppLayout>
);
