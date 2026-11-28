import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    BookOpen,
    CalendarDays,
    CheckCircle2,
    CreditCard,
    MapPin,
} from 'lucide-react';
import { StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { EmptyState } from '@/components/public/empty-state';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatDateRange, formatRupiah } from '@/lib/format';
import {
    ENROLLMENT_TONE,
    PAYMENT_TONE,
    layout,
    surface,
    text,
} from '@/lib/theme';
import { show as showEnrollment } from '@/routes/peserta/enrollments';
import { show as showPayment } from '@/routes/peserta/payments';
import { index as schemesIndex } from '@/routes/schemes';

interface Props {
    stats: { active: number; awaitingAction: number; completed: number };
    actionItems: {
        registrationNumber: string;
        schemeName: string;
        status: string;
        statusLabel: string;
        action: string;
    }[];
    upcoming: {
        registrationNumber: string;
        schemeName: string;
        startDate: string;
        endDate: string;
        locationName: string | null;
    }[];
    openPayments: {
        invoiceNumber: string;
        totalAmount: string;
        status: string;
        statusLabel: string;
        expiresAt: string | null;
    }[];
}

export default function ParticipantDashboard({
    stats,
    actionItems,
    upcoming,
    openPayments,
}: Props) {
    const cards = [
        { label: 'Pelatihan aktif', value: stats.active, icon: BookOpen },
        {
            label: 'Menunggu tindakan',
            value: stats.awaitingAction,
            icon: CreditCard,
        },
        { label: 'Selesai', value: stats.completed, icon: CheckCircle2 },
    ];

    return (
        <>
            <Head title="Dashboard Peserta" />

            <div className={layout.page}>
                <Flash />

                <div>
                    <h1 className={text.pageTitle}>Dashboard</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Ringkasan pelatihan dan hal yang perlu Anda selesaikan.
                    </p>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    {cards.map((card) => (
                        <div key={card.label} className={`${surface.card} p-5`}>
                            <card.icon
                                className="size-5 text-muted-foreground"
                                aria-hidden
                            />
                            <p className="mt-3 text-3xl font-bold">
                                {card.value}
                            </p>
                            <p className={text.muted}>{card.label}</p>
                        </div>
                    ))}
                </div>

                {actionItems.length > 0 && (
                    <section className={layout.section}>
                        <h2 className={text.sectionTitle}>
                            Perlu Anda selesaikan
                        </h2>
                        <div className="grid gap-3">
                            {actionItems.map((item) => (
                                <Link
                                    key={item.registrationNumber}
                                    href={showEnrollment(
                                        item.registrationNumber,
                                    )}
                                    className="flex flex-wrap items-center gap-3 rounded-xl border border-kita-green-300 bg-kita-green-100/50 p-4 transition-colors hover:border-kita-green-500"
                                >
                                    <div className="min-w-0 flex-1">
                                        <p className="text-sm font-semibold">
                                            {item.schemeName}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {item.action}
                                        </p>
                                    </div>
                                    <StatusBadge
                                        label={item.statusLabel}
                                        tone={ENROLLMENT_TONE[item.status]}
                                    />
                                    <ArrowRight
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                </Link>
                            ))}
                        </div>
                    </section>
                )}

                {openPayments.length > 0 && (
                    <section className={layout.section}>
                        <h2 className={text.sectionTitle}>Tagihan terbuka</h2>
                        <div className="grid gap-3">
                            {openPayments.map((payment) => (
                                <Link
                                    key={payment.invoiceNumber}
                                    href={showPayment(payment.invoiceNumber)}
                                    className={`${surface.card} flex flex-wrap items-center gap-3 p-4 transition-colors hover:border-foreground/25`}
                                >
                                    <CreditCard
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                    <div className="min-w-0 flex-1">
                                        <p className={text.mono}>
                                            {payment.invoiceNumber}
                                        </p>
                                        {payment.expiresAt && (
                                            <p className="text-xs text-muted-foreground">
                                                Batas bayar{' '}
                                                {formatDate(payment.expiresAt)}
                                            </p>
                                        )}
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
                    </section>
                )}

                <section className={layout.section}>
                    <h2 className={text.sectionTitle}>Jadwal mendatang</h2>
                    {upcoming.length > 0 ? (
                        <div className="grid gap-3">
                            {upcoming.map((item) => (
                                <Link
                                    key={item.registrationNumber}
                                    href={showEnrollment(
                                        item.registrationNumber,
                                    )}
                                    className={`${surface.card} p-4 transition-colors hover:border-foreground/25`}
                                >
                                    <p className="text-sm font-semibold">
                                        {item.schemeName}
                                    </p>
                                    <dl className="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-muted-foreground">
                                        <div className="flex items-center gap-1.5">
                                            <CalendarDays
                                                className="size-3.5"
                                                aria-hidden
                                            />
                                            <dt className="sr-only">Tanggal</dt>
                                            <dd>
                                                {formatDateRange(
                                                    item.startDate,
                                                    item.endDate,
                                                )}
                                            </dd>
                                        </div>
                                        <div className="flex items-center gap-1.5">
                                            <MapPin
                                                className="size-3.5"
                                                aria-hidden
                                            />
                                            <dt className="sr-only">Lokasi</dt>
                                            <dd>
                                                {item.locationName ?? 'Daring'}
                                            </dd>
                                        </div>
                                    </dl>
                                </Link>
                            ))}
                        </div>
                    ) : (
                        <EmptyState
                            title="Belum ada jadwal mendatang"
                            description="Pilih program pelatihan untuk memulai."
                            action={
                                <Button asChild>
                                    <Link href={schemesIndex()}>
                                        Lihat Program Pelatihan
                                    </Link>
                                </Button>
                            }
                        />
                    )}
                </section>
            </div>
        </>
    );
}

ParticipantDashboard.layout = (page: React.ReactNode) => (
    <AppLayout breadcrumbs={[{ title: 'Dashboard', href: '/peserta' }]}>
        {page}
    </AppLayout>
);
