import { Form, Head, router, usePage } from '@inertiajs/react';
import { Building2, Search } from 'lucide-react';
import { useState } from 'react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import {
    CheckboxField,
    TextAreaField,
    TextField,
} from '@/components/admin/resource-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { destroy, index, store, update } from '@/routes/admin/companies';

interface Company {
    id: number;
    name: string;
    slug: string;
    legal_name: string | null;
    npwp: string | null;
    industry: string | null;
    address: string | null;
    city: string | null;
    phone: string | null;
    email: string | null;
    website: string | null;
    pic_name: string | null;
    pic_position: string | null;
    pic_phone: string | null;
    pic_email: string | null;
    is_partner: boolean;
    notes: string | null;
    inquiriesCount: number;
    enrollmentsCount: number;
}

interface Props {
    companies: Company[];
    filters: { cari: string | null };
}

export default function CompanyIndex({ companies, filters }: Props) {
    const [editing, setEditing] = useState<Company | null>(null);
    const [creating, setCreating] = useState(false);
    const [search, setSearch] = useState(filters.cari ?? '');
    const { errors } = usePage<{ errors: Record<string, string> }>().props;

    const closeAll = () => {
        setEditing(null);
        setCreating(false);
    };

    const submitSearch = (event: React.FormEvent) => {
        event.preventDefault();
        router.get(index().url, search ? { cari: search } : {}, {
            preserveState: true,
            replace: true,
        });
    };

    return (
        <>
            <Head title="Perusahaan" />

            <div className={layout.page}>
                <Flash />

                {errors.delete && (
                    <p className="rounded-md bg-rose-100 px-4 py-3 text-sm text-rose-800 dark:bg-rose-950 dark:text-rose-300">
                        {errors.delete}
                    </p>
                )}

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={text.pageTitle}>Perusahaan</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            Klien pelatihan in-house · {companies.length}{' '}
                            perusahaan
                        </p>
                    </div>
                    <Button
                        onClick={() => {
                            setCreating(true);
                            setEditing(null);
                        }}
                    >
                        Tambah Perusahaan
                    </Button>
                </div>

                <form
                    onSubmit={submitSearch}
                    className="flex flex-wrap items-center gap-2"
                >
                    <div className="relative min-w-0 flex-1 sm:max-w-xs">
                        <Search
                            className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden
                        />
                        <Input
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Cari nama, kota, atau PIC"
                            className="pl-9"
                            aria-label="Cari perusahaan"
                        />
                    </div>
                    <Button type="submit" variant="outline">
                        Cari
                    </Button>
                    {filters.cari && (
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => {
                                setSearch('');
                                router.get(index().url);
                            }}
                        >
                            Bersihkan
                        </Button>
                    )}
                </form>

                <DataTable
                    rows={companies}
                    rowKey={(row) => row.id}
                    empty="Belum ada perusahaan terdata."
                    columns={[
                        {
                            header: 'Perusahaan',
                            cell: (row) => (
                                <div className="flex items-start gap-2">
                                    <Building2
                                        className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                        aria-hidden
                                    />
                                    <div>
                                        <p className="font-medium">
                                            {row.name}
                                        </p>
                                        {row.legal_name && (
                                            <p className="text-xs text-muted-foreground">
                                                {row.legal_name}
                                            </p>
                                        )}
                                    </div>
                                </div>
                            ),
                        },
                        {
                            header: 'Kota',
                            cell: (row) => row.city ?? '—',
                        },
                        {
                            header: 'PIC',
                            cell: (row) =>
                                row.pic_name ? (
                                    <div>
                                        <p>{row.pic_name}</p>
                                        {row.pic_phone && (
                                            <p className="text-xs text-muted-foreground">
                                                {row.pic_phone}
                                            </p>
                                        )}
                                    </div>
                                ) : (
                                    '—'
                                ),
                        },
                        {
                            header: 'Peserta',
                            cell: (row) => `${row.enrollmentsCount} peserta`,
                        },
                        {
                            header: 'Permintaan',
                            cell: (row) => `${row.inquiriesCount}`,
                        },
                        {
                            header: 'Mitra',
                            cell: (row) => (
                                <StatusBadge
                                    label={row.is_partner ? 'Mitra' : 'Klien'}
                                    tone={
                                        row.is_partner ? 'success' : 'neutral'
                                    }
                                />
                            ),
                        },
                        {
                            header: 'Aksi',
                            className: 'text-right',
                            cell: (row) => (
                                <div className="flex justify-end gap-2">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setEditing(row);
                                            setCreating(false);
                                        }}
                                        className="text-sm hover:underline"
                                    >
                                        Ubah
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    `Hapus perusahaan "${row.name}"?`,
                                                )
                                            ) {
                                                router.delete(
                                                    destroy(row.id).url,
                                                );
                                            }
                                        }}
                                        className="text-sm text-rose-600 hover:underline"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            ),
                        },
                    ]}
                />

                {(creating || editing) && (
                    <section className={`${surface.card} p-5`}>
                        <h2 className={text.sectionTitle}>
                            {editing
                                ? `Ubah: ${editing.name}`
                                : 'Tambah Perusahaan'}
                        </h2>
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
                            key={editing?.id ?? 'baru'}
                            {...(editing
                                ? update.form(editing.id)
                                : store.form())}
                            resetOnSuccess={!editing}
                            onSuccess={closeAll}
                            className="mt-4 space-y-4"
                        >
                            {({ processing, errors: formErrors }) => (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <TextField
                                            name="name"
                                            label="Nama perusahaan"
                                            defaultValue={editing?.name}
                                            error={formErrors.name}
                                            required
                                        />
                                        <TextField
                                            name="legal_name"
                                            label="Nama badan hukum"
                                            defaultValue={editing?.legal_name}
                                            error={formErrors.legal_name}
                                        />
                                    </div>

                                    <div className="grid gap-4 sm:grid-cols-3">
                                        <TextField
                                            name="npwp"
                                            label="NPWP"
                                            defaultValue={editing?.npwp}
                                            error={formErrors.npwp}
                                        />
                                        <TextField
                                            name="industry"
                                            label="Bidang usaha"
                                            defaultValue={editing?.industry}
                                            error={formErrors.industry}
                                        />
                                        <TextField
                                            name="city"
                                            label="Kota"
                                            defaultValue={editing?.city}
                                            error={formErrors.city}
                                        />
                                    </div>

                                    <TextAreaField
                                        name="address"
                                        label="Alamat"
                                        rows={2}
                                        defaultValue={editing?.address}
                                        error={formErrors.address}
                                    />

                                    <div className="grid gap-4 sm:grid-cols-3">
                                        <TextField
                                            name="phone"
                                            label="Telepon"
                                            defaultValue={editing?.phone}
                                            error={formErrors.phone}
                                        />
                                        <TextField
                                            name="email"
                                            label="Email"
                                            type="email"
                                            defaultValue={editing?.email}
                                            error={formErrors.email}
                                        />
                                        <TextField
                                            name="website"
                                            label="Situs web"
                                            defaultValue={editing?.website}
                                            error={formErrors.website}
                                        />
                                    </div>

                                    <div className="grid gap-4 sm:grid-cols-4">
                                        <TextField
                                            name="pic_name"
                                            label="Nama PIC"
                                            defaultValue={editing?.pic_name}
                                            error={formErrors.pic_name}
                                        />
                                        <TextField
                                            name="pic_position"
                                            label="Jabatan PIC"
                                            defaultValue={editing?.pic_position}
                                            error={formErrors.pic_position}
                                        />
                                        <TextField
                                            name="pic_phone"
                                            label="Telepon PIC"
                                            defaultValue={editing?.pic_phone}
                                            error={formErrors.pic_phone}
                                        />
                                        <TextField
                                            name="pic_email"
                                            label="Email PIC"
                                            type="email"
                                            defaultValue={editing?.pic_email}
                                            error={formErrors.pic_email}
                                        />
                                    </div>

                                    <TextAreaField
                                        name="notes"
                                        label="Catatan"
                                        rows={3}
                                        defaultValue={editing?.notes}
                                        error={formErrors.notes}
                                    />

                                    <CheckboxField
                                        name="is_partner"
                                        label="Tampilkan sebagai mitra di situs publik"
                                        defaultChecked={
                                            editing?.is_partner ?? false
                                        }
                                    />

                                    <div className="flex gap-3">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            {editing ? 'Simpan' : 'Tambah'}
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            onClick={closeAll}
                                        >
                                            Batal
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </section>
                )}
            </div>
        </>
    );
}

CompanyIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Perusahaan', href: '/admin/perusahaan' },
        ]}
    >
        {page}
    </AppLayout>
);
