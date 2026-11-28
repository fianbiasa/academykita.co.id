import { Head, router } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    ExternalLink,
    Receipt,
} from 'lucide-react';
import { StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { ReviewActions } from '@/components/admin/review-actions';
import { EmptyState } from '@/components/public/empty-state';
import { Pagination } from '@/components/public/pagination';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatRupiah } from '@/lib/format';
import { PAYMENT_TONE, REVIEW_TONE, layout, surface, text } from '@/lib/theme';
import { approve, index, reject } from '@/routes/admin/payments';
import type { Paginated } from '@/types/public';

interface Proof {
    id: number;
    senderName: string;
    senderBank: string | null;
    transferredAt: string | null;
    amount: string | null;
    status: string;
    statusLabel: string;
    rejectionReason: string | null;
    amountMatches: boolean;
    url: string;
}

interface Row {
    invoiceNumber: string;
    payerName: string | null;
    payerEmail: string | null;
    totalAmount: string;
    status: string;
    statusLabel: string;
    providerLabel: string;
    createdAt: string | null;
    paidAt: string | null;
    verifierName: string | null;
    proofs: Proof[];
}

export default function PaymentVerification({
    payments,
    statuses,
    filters,
    awaitingCount,
}: {
    payments: Paginated<Row>;
    statuses: { value: string; label: string }[];
    filters: { status: string };
    awaitingCount: number;
}) {
    return (
        <>
            <Head title="Verifikasi Pembayaran" />

            <div className={layout.page}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={text.pageTitle}>
                            Verifikasi Pembayaran
                        </h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {awaitingCount} tagihan menunggu verifikasi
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

                {payments.data.length > 0 ? (
                    <div className="grid gap-4">
                        {payments.data.map((payment) => (
                            <div
                                key={payment.invoiceNumber}
                                className={`${surface.card} p-5`}
                            >
                                <div className="flex flex-wrap items-start justify-between gap-4">
                                    <div className="min-w-0">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Receipt
                                                className="size-4 text-muted-foreground"
                                                aria-hidden
                                            />
                                            <span className={text.mono}>
                                                {payment.invoiceNumber}
                                            </span>
                                            <StatusBadge
                                                label={payment.statusLabel}
                                                tone={
                                                    PAYMENT_TONE[payment.status]
                                                }
                                            />
                                        </div>
                                        <p className="mt-1.5 text-sm font-semibold">
                                            {payment.payerName}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {payment.payerEmail} ·{' '}
                                            {payment.providerLabel} ·{' '}
                                            {formatDate(payment.createdAt)}
                                        </p>
                                    </div>

                                    <div className="text-right">
                                        <p className="text-xs text-muted-foreground">
                                            Tagihan
                                        </p>
                                        <p className="text-lg font-extrabold">
                                            {formatRupiah(payment.totalAmount)}
                                        </p>
                                    </div>
                                </div>

                                {payment.proofs.length > 0 ? (
                                    <ul className="mt-4 space-y-3 border-t pt-4">
                                        {payment.proofs.map((proof) => (
                                            <li
                                                key={proof.id}
                                                className="rounded-lg border p-4"
                                            >
                                                <div className="flex flex-wrap items-start justify-between gap-3">
                                                    <div>
                                                        <p className="text-sm font-medium">
                                                            {proof.senderName}
                                                        </p>
                                                        <p className="text-xs text-muted-foreground">
                                                            {[
                                                                proof.senderBank,
                                                                proof.transferredAt,
                                                            ]
                                                                .filter(Boolean)
                                                                .join(' · ')}
                                                        </p>
                                                    </div>

                                                    <div className="flex items-center gap-3">
                                                        {proof.amount && (
                                                            <span
                                                                className={
                                                                    proof.amountMatches
                                                                        ? 'flex items-center gap-1.5 text-sm font-medium text-emerald-700 dark:text-emerald-400'
                                                                        : 'flex items-center gap-1.5 text-sm font-medium text-amber-700 dark:text-amber-400'
                                                                }
                                                            >
                                                                {proof.amountMatches ? (
                                                                    <CheckCircle2
                                                                        className="size-4"
                                                                        aria-hidden
                                                                    />
                                                                ) : (
                                                                    <AlertTriangle
                                                                        className="size-4"
                                                                        aria-hidden
                                                                    />
                                                                )}
                                                                {formatRupiah(
                                                                    proof.amount,
                                                                )}
                                                            </span>
                                                        )}
                                                        <StatusBadge
                                                            label={
                                                                proof.statusLabel
                                                            }
                                                            tone={
                                                                REVIEW_TONE[
                                                                    proof.status
                                                                ]
                                                            }
                                                        />
                                                        <a
                                                            href={proof.url}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            aria-label="Buka bukti transfer"
                                                            className="text-muted-foreground hover:text-foreground"
                                                        >
                                                            <ExternalLink className="size-4" />
                                                        </a>
                                                    </div>
                                                </div>

                                                {proof.amount &&
                                                    !proof.amountMatches && (
                                                        <p className="mt-2 rounded-md bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                                                            Nominal yang
                                                            dilaporkan berbeda
                                                            dari tagihan.
                                                            Periksa bukti
                                                            sebelum menyetujui.
                                                        </p>
                                                    )}

                                                {proof.rejectionReason && (
                                                    <p className="mt-2 rounded-md bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:bg-rose-950 dark:text-rose-300">
                                                        Ditolak:{' '}
                                                        {proof.rejectionReason}
                                                    </p>
                                                )}

                                                <a
                                                    href={proof.url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    <img
                                                        src={proof.url}
                                                        alt={`Bukti transfer dari ${proof.senderName}`}
                                                        loading="lazy"
                                                        className="mt-3 max-h-64 rounded-lg border object-contain"
                                                    />
                                                </a>

                                                {proof.status === 'pending' && (
                                                    <div className="mt-4 border-t pt-4">
                                                        <ReviewActions
                                                            approveForm={approve.form(
                                                                proof.id,
                                                            )}
                                                            rejectForm={reject.form(
                                                                proof.id,
                                                            )}
                                                            rejectHint="Jelaskan apa yang salah — nominal, rekening tujuan, atau bukti tidak terbaca."
                                                        />
                                                    </div>
                                                )}
                                            </li>
                                        ))}
                                    </ul>
                                ) : (
                                    <p
                                        className={`mt-4 border-t pt-4 ${text.muted}`}
                                    >
                                        Peserta belum mengunggah bukti transfer.
                                    </p>
                                )}

                                {payment.paidAt && (
                                    <p className="mt-3 text-xs text-muted-foreground">
                                        Lunas {payment.paidAt}
                                        {payment.verifierName &&
                                            ` · diverifikasi ${payment.verifierName}`}
                                    </p>
                                )}
                            </div>
                        ))}
                    </div>
                ) : (
                    <EmptyState
                        title="Tidak ada tagihan pada status ini"
                        description="Antrean verifikasi pembayaran sedang kosong."
                    />
                )}

                <Pagination meta={payments} />
            </div>
        </>
    );
}

PaymentVerification.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Verifikasi Pembayaran', href: '/admin/pembayaran' },
        ]}
    >
        {page}
    </AppLayout>
);
