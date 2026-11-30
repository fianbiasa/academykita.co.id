import { Head, Link } from '@inertiajs/react';
import { CalendarDays, FileText, MapPin, Plus } from 'lucide-react';
import { StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { EmptyState } from '@/components/public/empty-state';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { formatDateRange, formatRupiah } from '@/lib/format';
import { ENROLLMENT_TONE, layout, surface, text } from '@/lib/theme';
import { show } from '@/routes/peserta/enrollments';
import { index as schemesIndex } from '@/routes/schemes';

interface Row {
    registrationNumber: string;
    schemeName: string;
    batchCode: string;
    startDate: string;
    endDate: string;
    locationName: string | null;
    status: string;
    statusLabel: string;
    totalAmount: string;
}

export default function EnrollmentIndex({
    enrollments,
}: {
    enrollments: Row[];
}) {
    return (
        <>
            <Head title="Pelatihan Saya" />

            <div className={layout.page}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={text.pageTitle}>Pelatihan Saya</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {enrollments.length} pendaftaran
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={schemesIndex()}>
                            <Plus className="size-4" aria-hidden />
                            Daftar Pelatihan Baru
                        </Link>
                    </Button>
                </div>

                {enrollments.length > 0 ? (
                    <div className="grid gap-4">
                        {enrollments.map((item) => (
                            <Link
                                key={item.registrationNumber}
                                href={show(item.registrationNumber)}
                                className={`${surface.card} p-5 transition-colors hover:border-foreground/25`}
                            >
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p className={text.mono}>
                                            {item.registrationNumber}
                                        </p>
                                        <h2
                                            className={`mt-1 ${text.sectionTitle}`}
                                        >
                                            {item.schemeName}
                                        </h2>
                                    </div>
                                    <StatusBadge
                                        label={item.statusLabel}
                                        tone={ENROLLMENT_TONE[item.status]}
                                    />
                                </div>

                                <dl
                                    className={`mt-4 flex flex-wrap gap-x-6 gap-y-2 ${text.muted}`}
                                >
                                    <div className="flex items-center gap-1.5">
                                        <CalendarDays
                                            className="size-4"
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
                                            className="size-4"
                                            aria-hidden
                                        />
                                        <dt className="sr-only">Lokasi</dt>
                                        <dd>{item.locationName ?? 'Daring'}</dd>
                                    </div>
                                    <div className="flex items-center gap-1.5">
                                        <FileText
                                            className="size-4"
                                            aria-hidden
                                        />
                                        <dt className="sr-only">Biaya</dt>
                                        <dd>
                                            {formatRupiah(item.totalAmount)}
                                        </dd>
                                    </div>
                                </dl>
                            </Link>
                        ))}
                    </div>
                ) : (
                    <EmptyState
                        title="Belum ada pendaftaran"
                        description="Pilih program pelatihan dan jadwal yang sesuai untuk memulai."
                        action={
                            <Button asChild>
                                <Link href={schemesIndex()}>
                                    Lihat Program Pelatihan
                                </Link>
                            </Button>
                        }
                    />
                )}
            </div>
        </>
    );
}

EnrollmentIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/peserta' },
            { title: 'Pelatihan Saya', href: '/peserta/pendaftaran' },
        ]}
    >
        {page}
    </AppLayout>
);
