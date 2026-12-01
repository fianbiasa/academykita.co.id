import { Form, Head, Link, router } from '@inertiajs/react';
import {
    Download,
    Megaphone,
    Send,
    Ticket,
    Users,
    XCircle,
} from 'lucide-react';
import { useState } from 'react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { Pagination } from '@/components/public/pagination';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text, type Tone } from '@/lib/theme';
import { announcement, edit, index, registrants } from '@/routes/admin/events';
import {
    cancel,
    exportMethod,
    resend,
} from '@/routes/admin/events/registrants';
import type { Paginated } from '@/types/public';
import { Input } from '@/components/ui/input';

const REGISTRATION_TONE: Record<string, Tone> = {
    registered: 'info',
    confirmed: 'success',
    attended: 'success',
    cancelled: 'danger',
};

interface Row {
    id: number;
    ticketCode: string;
    name: string;
    email: string;
    phone: string | null;
    companyName: string | null;
    jobTitle: string | null;
    status: string;
    statusLabel: string;
    checkedInLabel: string | null;
    hasAccount: boolean;
}

interface Props {
    event: {
        id: number;
        title: string;
        slug: string;
        startsAtLabel: string;
        statusLabel: string;
        quota: number | null;
        seatsTaken: number;
        seatsLeft: number | null;
        attendedCount: number;
        isFree: boolean;
    };
    registrants: Paginated<Row>;
    statuses: { value: string; label: string }[];
    filters: { status?: string; cari?: string };
}

export default function EventRegistrants({
    event,
    registrants: rows,
    statuses,
    filters,
}: Props) {
    const [announcing, setAnnouncing] = useState(false);

    const apply = (next: Record<string, string | undefined>) =>
        router.get(
            registrants(event.id).url,
            { ...filters, ...next, page: undefined },
            { preserveState: true, replace: true },
        );

    const tiles = [
        { label: 'Terdaftar', value: event.seatsTaken, icon: Users },
        {
            label: 'Sisa kursi',
            value: event.seatsLeft ?? '∞',
            icon: Ticket,
        },
        { label: 'Hadir', value: event.attendedCount, icon: Users },
    ];

    return (
        <>
            <Head title={`Pendaftar — ${event.title}`} />

            <div className={layout.page}>
                <Flash />

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className={text.pageTitle}>{event.title}</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {event.statusLabel} ·{' '}
                            <Link
                                href={edit(event.id)}
                                className="hover:underline"
                            >
                                Ubah acara
                            </Link>{' '}
                            ·{' '}
                            <Link href={index()} className="hover:underline">
                                Semua acara
                            </Link>
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setAnnouncing((open) => !open)}
                        >
                            <Megaphone className="size-4" aria-hidden />
                            Pengumuman
                        </Button>
                        <a
                            href={exportMethod(event.id).url}
                            className="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90"
                        >
                            <Download className="size-4" aria-hidden />
                            Ekspor CSV
                        </a>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    {tiles.map((tile) => (
                        <div key={tile.label} className={`${surface.card} p-5`}>
                            <tile.icon
                                className="size-5 text-muted-foreground"
                                aria-hidden
                            />
                            <p className="mt-3 text-3xl font-bold">
                                {tile.value}
                            </p>
                            <p className={text.muted}>{tile.label}</p>
                        </div>
                    ))}
                </div>

                {announcing && (
                    <Form
                        {...announcement.form(event.id)}
                        onSuccess={() => setAnnouncing(false)}
                        className={`${surface.card} space-y-3 p-5`}
                    >
                        {({ processing, errors }) => (
                            <>
                                <h2 className={text.sectionTitle}>
                                    Pengumuman ke seluruh pendaftar aktif
                                </h2>
                                <p className={text.muted}>
                                    Pendaftar yang sudah membatalkan tidak ikut
                                    dikirimi.
                                </p>
                                <Input
                                    name="subject"
                                    placeholder="Judul pengumuman"
                                    required
                                    minLength={5}
                                    maxLength={150}
                                />
                                {errors.subject && (
                                    <p className="text-xs text-rose-600">
                                        {errors.subject}
                                    </p>
                                )}
                                <textarea
                                    name="body"
                                    rows={5}
                                    required
                                    minLength={20}
                                    maxLength={5000}
                                    placeholder="Isi pengumuman, minimal 20 karakter"
                                    className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                />
                                {errors.body && (
                                    <p className="text-xs text-rose-600">
                                        {errors.body}
                                    </p>
                                )}
                                <div className="flex gap-2">
                                    <Button type="submit" disabled={processing}>
                                        <Send className="size-4" aria-hidden />
                                        Kirim Pengumuman
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => setAnnouncing(false)}
                                    >
                                        Batal
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                )}

                <div className="flex flex-wrap gap-3">
                    <select
                        value={filters.status ?? ''}
                        onChange={(e) =>
                            apply({ status: e.target.value || undefined })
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

                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            const value = new FormData(e.currentTarget).get(
                                'cari',
                            );
                            apply({ cari: (value as string) || undefined });
                        }}
                    >
                        <Input
                            name="cari"
                            defaultValue={filters.cari}
                            placeholder="Cari nama, email, atau kode tiket"
                            className="w-72"
                        />
                    </form>
                </div>

                <DataTable
                    rows={rows.data}
                    rowKey={(row) => row.id}
                    empty="Belum ada pendaftar pada filter ini."
                    columns={[
                        {
                            header: 'Pendaftar',
                            cell: (row) => (
                                <div>
                                    <p className="font-medium">{row.name}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {row.email}
                                        {row.phone && ` · ${row.phone}`}
                                    </p>
                                </div>
                            ),
                        },
                        {
                            header: 'Instansi',
                            cell: (row) => (
                                <div className="text-xs">
                                    <p>{row.companyName ?? '—'}</p>
                                    {row.jobTitle && (
                                        <p className="text-muted-foreground">
                                            {row.jobTitle}
                                        </p>
                                    )}
                                </div>
                            ),
                        },
                        {
                            header: 'Kode tiket',
                            cell: (row) => (
                                <span className={text.mono}>
                                    {row.ticketCode}
                                </span>
                            ),
                        },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={row.statusLabel}
                                    tone={REGISTRATION_TONE[row.status]}
                                />
                            ),
                        },
                        {
                            header: '',
                            cell: (row) => (
                                <div className="flex justify-end gap-1">
                                    {row.status !== 'cancelled' && (
                                        <Form {...resend.form(row.id)}>
                                            {({ processing }) => (
                                                <Button
                                                    type="submit"
                                                    size="sm"
                                                    variant="ghost"
                                                    disabled={processing}
                                                    title="Kirim ulang e-tiket"
                                                >
                                                    <Send
                                                        className="size-3.5"
                                                        aria-hidden
                                                    />
                                                </Button>
                                            )}
                                        </Form>
                                    )}
                                    {row.status !== 'cancelled' &&
                                        row.status !== 'attended' && (
                                            <Form {...cancel.form(row.id)}>
                                                {({ processing }) => (
                                                    <Button
                                                        type="submit"
                                                        size="sm"
                                                        variant="ghost"
                                                        disabled={processing}
                                                        className="text-rose-600"
                                                        title="Batalkan pendaftaran"
                                                    >
                                                        <XCircle
                                                            className="size-3.5"
                                                            aria-hidden
                                                        />
                                                    </Button>
                                                )}
                                            </Form>
                                        )}
                                </div>
                            ),
                            className: 'text-right',
                        },
                    ]}
                />

                <Pagination meta={rows} />
            </div>
        </>
    );
}

EventRegistrants.layout = (page: React.ReactNode) => (
    <AppLayout>{page}</AppLayout>
);
