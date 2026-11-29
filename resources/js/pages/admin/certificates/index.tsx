import { Head, Link, router } from '@inertiajs/react';
import { Award, BadgeCheck, BadgeX, CalendarClock } from 'lucide-react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { Pagination } from '@/components/public/pagination';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { CERTIFICATE_TONE, layout, surface, text } from '@/lib/theme';
import { index, issue, show } from '@/routes/admin/certificates';
import type { Paginated } from '@/types/public';

interface Row {
    id: number;
    number: string;
    holderName: string;
    schemeName: string;
    typeLabel: string;
    status: string;
    statusLabel: string;
    issuedAt: string;
    validUntil: string | null;
    isValid: boolean;
}

interface Props {
    certificates: Paginated<Row>;
    statuses: { value: string; label: string }[];
    types: { value: string; label: string }[];
    filters: { status?: string; tipe?: string; cari?: string };
    counts: { issued: number; revoked: number; expired: number };
}

export default function CertificateIndex({
    certificates,
    statuses,
    types,
    filters,
    counts,
}: Props) {
    const apply = (next: Record<string, string | undefined>) =>
        router.get(
            index().url,
            { ...filters, ...next, page: undefined },
            { preserveState: true, replace: true },
        );

    const tiles = [
        {
            label: 'Berlaku',
            value: counts.issued,
            href: index({ query: { status: 'issued' } }),
            icon: BadgeCheck,
        },
        {
            label: 'Kedaluwarsa',
            value: counts.expired,
            href: index({ query: { status: 'expired' } }),
            icon: CalendarClock,
        },
        {
            label: 'Dicabut',
            value: counts.revoked,
            href: index({ query: { status: 'revoked' } }),
            icon: BadgeX,
        },
    ];

    return (
        <>
            <Head title="Sertifikat" />

            <div className={layout.page}>
                <Flash />

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className={text.pageTitle}>Sertifikat</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {certificates.total} sertifikat diterbitkan
                        </p>
                    </div>
                    <Link
                        href={issue()}
                        className="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90"
                    >
                        <Award className="size-4" aria-hidden />
                        Terbitkan Sertifikat
                    </Link>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    {tiles.map((tile) => (
                        <Link
                            key={tile.label}
                            href={tile.href}
                            className={`${surface.card} p-5 transition-colors hover:border-foreground/25`}
                        >
                            <tile.icon
                                className="size-5 text-muted-foreground"
                                aria-hidden
                            />
                            <p className="mt-3 text-3xl font-bold">
                                {tile.value}
                            </p>
                            <p className={text.muted}>{tile.label}</p>
                        </Link>
                    ))}
                </div>

                <div className="flex flex-wrap gap-3">
                    <select
                        value={filters.status ?? ''}
                        onChange={(event) =>
                            apply({ status: event.target.value || undefined })
                        }
                        aria-label="Saring berdasarkan status"
                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option value="">Semua status</option>
                        {statuses.map((status) => (
                            <option key={status.value} value={status.value}>
                                {status.label}
                            </option>
                        ))}
                    </select>

                    <select
                        value={filters.tipe ?? ''}
                        onChange={(event) =>
                            apply({ tipe: event.target.value || undefined })
                        }
                        aria-label="Saring berdasarkan jenis"
                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option value="">Semua jenis</option>
                        {types.map((type) => (
                            <option key={type.value} value={type.value}>
                                {type.label}
                            </option>
                        ))}
                    </select>

                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            const value = new FormData(event.currentTarget).get(
                                'cari',
                            );
                            apply({ cari: (value as string) || undefined });
                        }}
                    >
                        <Input
                            name="cari"
                            defaultValue={filters.cari}
                            placeholder="Cari nomor atau nama pemegang"
                            className="w-72"
                        />
                    </form>
                </div>

                <DataTable
                    rows={certificates.data}
                    rowKey={(row) => row.id}
                    empty="Belum ada sertifikat pada filter ini."
                    columns={[
                        {
                            header: 'Nomor',
                            cell: (row) => (
                                <Link
                                    href={show(row.id)}
                                    className="font-mono text-xs hover:underline"
                                >
                                    {row.number}
                                </Link>
                            ),
                        },
                        {
                            header: 'Pemegang',
                            cell: (row) => (
                                <div>
                                    <p className="font-medium">
                                        {row.holderName}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {row.schemeName}
                                    </p>
                                </div>
                            ),
                        },
                        {
                            header: 'Jenis',
                            cell: (row) => row.typeLabel,
                        },
                        {
                            header: 'Terbit',
                            cell: (row) => formatDate(row.issuedAt),
                        },
                        {
                            header: 'Berlaku sampai',
                            cell: (row) =>
                                row.validUntil ? (
                                    formatDate(row.validUntil)
                                ) : (
                                    <span className="text-muted-foreground">
                                        Tanpa batas
                                    </span>
                                ),
                        },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={row.statusLabel}
                                    tone={CERTIFICATE_TONE[row.status]}
                                />
                            ),
                        },
                    ]}
                />

                <Pagination meta={certificates} />
            </div>
        </>
    );
}

CertificateIndex.layout = (page: React.ReactNode) => (
    <AppLayout>{page}</AppLayout>
);
