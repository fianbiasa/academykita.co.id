import { Head, Link } from '@inertiajs/react';
import { Receipt } from 'lucide-react';
import { StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { EmptyState } from '@/components/public/empty-state';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatRupiah } from '@/lib/format';
import { PAYMENT_TONE, layout, surface, text } from '@/lib/theme';
import { show } from '@/routes/peserta/payments';

interface Row {
    invoiceNumber: string;
    totalAmount: string;
    status: string;
    statusLabel: string;
    providerLabel: string;
    expiresAt: string | null;
    paidAt: string | null;
    createdAt: string | null;
}

export default function PaymentIndex({ payments }: { payments: Row[] }) {
    return (
        <>
            <Head title="Pembayaran & Invoice" />

            <div className={layout.page}>
                <Flash />

                <div>
                    <h1 className={text.pageTitle}>Pembayaran & Invoice</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        {payments.length} tagihan
                    </p>
                </div>

                {payments.length > 0 ? (
                    <div className="grid gap-4">
                        {payments.map((payment) => (
                            <Link
                                key={payment.invoiceNumber}
                                href={show(payment.invoiceNumber)}
                                className={`${surface.card} flex flex-wrap items-center gap-4 p-5 transition-colors hover:border-foreground/25`}
                            >
                                <Receipt
                                    className="size-5 text-muted-foreground"
                                    aria-hidden
                                />
                                <div className="min-w-0 flex-1">
                                    <p className={text.mono}>
                                        {payment.invoiceNumber}
                                    </p>
                                    <p className="mt-0.5 text-sm text-muted-foreground">
                                        {payment.providerLabel} · dibuat{' '}
                                        {formatDate(payment.createdAt)}
                                    </p>
                                </div>
                                <p className="text-sm font-semibold">
                                    {formatRupiah(payment.totalAmount)}
                                </p>
                                <StatusBadge
                                    label={payment.statusLabel}
                                    tone={PAYMENT_TONE[payment.status]}
                                />
                            </Link>
                        ))}
                    </div>
                ) : (
                    <EmptyState
                        title="Belum ada tagihan"
                        description="Tagihan muncul setelah Anda melanjutkan pendaftaran ke tahap pembayaran."
                    />
                )}
            </div>
        </>
    );
}

PaymentIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/peserta' },
            { title: 'Pembayaran', href: '/peserta/pembayaran' },
        ]}
    >
        {page}
    </AppLayout>
);
