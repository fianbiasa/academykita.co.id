import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { PanelFormulir } from '@/components/admin/panel-formulir';
import { Pagination } from '@/components/public/pagination';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { formatDate, formatRupiah } from '@/lib/format';
import { index, update } from '@/routes/admin/inquiries';
import type { Paginated } from '@/types/public';
import { layout, text } from '@/lib/theme';
import { Input } from '@/components/ui/input';

interface Row {
    id: number;
    companyName: string;
    contactName: string;
    contactEmail: string;
    contactPhone: string;
    schemeName: string | null;
    participantCount: number | null;
    preferredStartDate: string | null;
    message: string | null;
    status: string;
    statusLabel: string;
    quotedAmount: string | null;
    handlerName: string | null;
    createdAt: string | null;
}

const TONE: Record<string, 'neutral' | 'success' | 'warning' | 'danger'> = {
    new: 'warning',
    contacted: 'neutral',
    quoted: 'neutral',
    negotiating: 'neutral',
    won: 'success',
    lost: 'danger',
};

export default function InquiryIndex({
    inquiries,
    statuses,
    filters,
}: {
    inquiries: Paginated<Row>;
    statuses: { value: string; label: string }[];
    filters: { status: string };
}) {
    const [editing, setEditing] = useState<Row | null>(null);

    return (
        <>
            <Head title="Permintaan Korporat" />

            <div className={`${layout.page}`}>
                <Flash />

                <div>
                    <h1 className={`${text.pageTitle}`}>Permintaan Korporat</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        {inquiries.total} permintaan in-house training
                    </p>
                </div>

                <select
                    value={filters.status}
                    onChange={(event) =>
                        router.get(
                            index().url,
                            { status: event.target.value || undefined },
                            { preserveState: true },
                        )
                    }
                    aria-label="Saring berdasarkan status"
                    className="h-9 max-w-xs rounded-md border border-input bg-transparent px-3 text-sm"
                >
                    <option value="">Semua status</option>
                    {statuses.map((status) => (
                        <option key={status.value} value={status.value}>
                            {status.label}
                        </option>
                    ))}
                </select>

                {editing && (
                    <PanelFormulir
                        judul={`Tindak lanjut: ${editing.companyName}`}
                        anakKunci={editing.id}
                    >
                        {editing.message && (
                            <p
                                className={`mt-2 rounded-md bg-muted/50 p-3 ${text.muted}`}
                            >
                                {editing.message}
                            </p>
                        )}

                        {/*
                            key memaksa panel ini dipasang ulang saat baris
                            yang diedit berganti. Seluruh field di sini tak
                            terkendali (defaultValue / defaultChecked), dan
                            nilai itu hanya berlaku saat elemen pertama
                            dipasang. Tanpa key, menekan "Ubah" pada baris
                            lain hanya mengganti judulnya: isiannya tetap
                            milik baris sebelumnya, dan Simpan menuliskannya
                            ke record yang salah.
                        */}
                        <Form
                            key={editing.id}
                            {...update.form(editing.id)}
                            className="mt-4 space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="status">
                                                Status
                                            </Label>
                                            <select
                                                id="status"
                                                name="status"
                                                defaultValue={editing.status}
                                                className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                            >
                                                {statuses.map((status) => (
                                                    <option
                                                        key={status.value}
                                                        value={status.value}
                                                    >
                                                        {status.label}
                                                    </option>
                                                ))}
                                            </select>
                                            <InputErrorText
                                                message={errors.status}
                                            />
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="quoted_amount">
                                                Nilai penawaran
                                            </Label>
                                            <Input
                                                id="quoted_amount"
                                                name="quoted_amount"
                                                type="number"
                                                min={0}
                                                defaultValue={
                                                    editing.quotedAmount ?? ''
                                                }
                                            />
                                            <InputErrorText
                                                message={errors.quoted_amount}
                                            />
                                        </div>
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="lost_reason">
                                            Alasan batal (bila status Batal)
                                        </Label>
                                        <Input
                                            id="lost_reason"
                                            name="lost_reason"
                                        />
                                        <InputErrorText
                                            message={errors.lost_reason}
                                        />
                                    </div>

                                    <div className="flex gap-3">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Simpan
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() => setEditing(null)}
                                        >
                                            Tutup
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </PanelFormulir>
                )}

                <DataTable
                    rows={inquiries.data}
                    rowKey={(row) => row.id}
                    empty="Belum ada permintaan korporat."
                    columns={[
                        {
                            header: 'Perusahaan',
                            cell: (row) => (
                                <div>
                                    <p className="font-medium">
                                        {row.companyName}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {row.contactName} · {row.contactEmail}
                                    </p>
                                </div>
                            ),
                        },
                        {
                            header: 'Skema',
                            cell: (row) => row.schemeName ?? 'Belum ditentukan',
                        },
                        {
                            header: 'Peserta',
                            cell: (row) => row.participantCount ?? '-',
                        },
                        {
                            header: 'Tanggal diinginkan',
                            cell: (row) => formatDate(row.preferredStartDate),
                        },
                        {
                            header: 'Penawaran',
                            cell: (row) =>
                                row.quotedAmount
                                    ? formatRupiah(row.quotedAmount)
                                    : '-',
                        },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={row.statusLabel}
                                    tone={TONE[row.status]}
                                />
                            ),
                        },
                        {
                            header: 'Aksi',
                            className: 'text-right',
                            cell: (row) => (
                                <button
                                    type="button"
                                    onClick={() => setEditing(row)}
                                    className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-blue-600 transition-colors hover:bg-ds-blue-50"
                                >
                                    Tindak lanjut
                                </button>
                            ),
                        },
                    ]}
                />

                <Pagination meta={inquiries} />
            </div>
        </>
    );
}

function InputErrorText({ message }: { message?: string }) {
    if (!message) {
        return null;
    }

    return <p className="text-xs text-rose-600">{message}</p>;
}

InquiryIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Permintaan Korporat', href: '/admin/korporat' },
        ]}
    >
        {page}
    </AppLayout>
);
