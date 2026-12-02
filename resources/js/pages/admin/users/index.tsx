import { Form, Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { PanelFormulir } from '@/components/admin/panel-formulir';
import InputError from '@/components/input-error';
import { Pagination } from '@/components/public/pagination';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { CheckboxField } from '@/components/admin/resource-field';
import AppLayout from '@/layouts/app-layout';
import { destroy, index, password, store, update } from '@/routes/admin/users';
import { hapus } from '@/lib/kirim';
import type { Auth } from '@/types/auth';
import type { Paginated } from '@/types/public';
import { layout, text } from '@/lib/theme';
import { SearchField } from '@/components/admin/search-field';
import { Input } from '@/components/ui/input';

interface Row {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    jobTitle: string | null;
    role: string;
    roleLabel: string;
    isActive: boolean;
    lastLoginAt: string | null;
}

export default function UserIndex({
    users,
    roles,
    filters,
}: {
    users: Paginated<Row>;
    roles: { value: string; label: string }[];
    filters: { peran: string; cari: string };
}) {
    const [editing, setEditing] = useState<Row | null>(null);
    const [creating, setCreating] = useState(false);

    /*
     * Tombol hapus disembunyikan pada baris akun sendiri. Pagarnya tetap
     * ada di sisi server — ini hanya agar tombol yang pasti ditolak
     * tidak ditawarkan.
     */
    const idSendiri = usePage<{ auth: Auth }>().props.auth.user.id;

    return (
        <>
            <Head title="Manajemen Akun" />

            <div className={`${layout.page}`}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={`${text.pageTitle}`}>Manajemen Akun</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {users.total} akun terdaftar
                        </p>
                    </div>
                    <Button
                        onClick={() => {
                            setCreating(true);
                            setEditing(null);
                        }}
                    >
                        Tambah Akun
                    </Button>
                </div>

                {creating && (
                    <PanelFormulir judul="Tambah Akun">
                        <Form
                            {...store.form()}
                            resetOnSuccess
                            className="mt-4 space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <Field
                                            label="Nama"
                                            name="name"
                                            error={errors.name}
                                            required
                                        />
                                        <Field
                                            label="Email"
                                            name="email"
                                            type="email"
                                            error={errors.email}
                                            required
                                        />
                                    </div>
                                    <div className="grid gap-4 sm:grid-cols-3">
                                        <Field
                                            label="Nomor telepon"
                                            name="phone"
                                            error={errors.phone}
                                        />
                                        <Field
                                            label="Jabatan"
                                            name="job_title"
                                            error={errors.job_title}
                                        />
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="role-new">
                                                Peran
                                            </Label>
                                            <select
                                                id="role-new"
                                                name="role"
                                                className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                            >
                                                {roles.map((role) => (
                                                    <option
                                                        key={role.value}
                                                        value={role.value}
                                                    >
                                                        {role.label}
                                                    </option>
                                                ))}
                                            </select>
                                            <InputError message={errors.role} />
                                        </div>
                                    </div>
                                    <Field
                                        label="Kata sandi awal"
                                        name="password"
                                        type="password"
                                        error={errors.password}
                                        required
                                    />
                                    <div className="flex gap-3">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Buat Akun
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() => setCreating(false)}
                                        >
                                            Batal
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </PanelFormulir>
                )}

                {editing && (
                    <PanelFormulir
                        judul={`Ubah Akun: ${editing.name}`}
                        anakKunci={editing.id}
                    >
                        {/*
                            key memaksa panel ini dipasang ulang saat baris
                            yang diedit berganti. Seluruh field di sini tak
                            terkendali (defaultValue / defaultChecked), dan
                            nilai itu hanya berlaku saat elemen pertama
                            dipasang. Tanpa key, menekan "Ubah" pada baris
                            lain hanya mengganti judulnya: isiannya tetap
                            milik baris sebelumnya, dan Simpan menuliskannya
                            ke record yang salah — termasuk peran akun.
                        */}
                        <Form
                            key={editing.id}
                            {...update.form(editing.id)}
                            onSuccess={() => setEditing(null)}
                            className="mt-4 space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <Field
                                            label="Nama"
                                            name="name"
                                            defaultValue={editing.name}
                                            error={errors.name}
                                            required
                                        />
                                        <Field
                                            label="Email"
                                            name="email"
                                            type="email"
                                            defaultValue={editing.email}
                                            error={errors.email}
                                            required
                                        />
                                    </div>
                                    <div className="grid gap-4 sm:grid-cols-3">
                                        <Field
                                            label="Nomor telepon"
                                            name="phone"
                                            defaultValue={editing.phone ?? ''}
                                            error={errors.phone}
                                        />
                                        <Field
                                            label="Jabatan"
                                            name="job_title"
                                            defaultValue={
                                                editing.jobTitle ?? ''
                                            }
                                            error={errors.job_title}
                                        />
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="role-edit">
                                                Peran
                                            </Label>
                                            <select
                                                id="role-edit"
                                                name="role"
                                                defaultValue={editing.role}
                                                className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                            >
                                                {roles.map((role) => (
                                                    <option
                                                        key={role.value}
                                                        value={role.value}
                                                    >
                                                        {role.label}
                                                    </option>
                                                ))}
                                            </select>
                                            <InputError message={errors.role} />
                                        </div>
                                    </div>
                                    <CheckboxField
                                        name="is_active"
                                        label="Akun aktif"
                                        defaultChecked={editing.isActive}
                                    />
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

                        {/*
                            Formulir terpisah, bukan kolom tambahan di
                            formulir atas. Menggabungkannya berarti setiap
                            penyuntingan nama atau jabatan ikut membawa
                            kolom kata sandi — kosong, dan karena itu
                            mudah tertimpa tanpa sengaja. Dipisah juga
                            menjaga agar hanya tindakan ini yang tercatat
                            sebagai penyetelan ulang di jejak audit.
                        */}
                        <div className="mt-6 border-t border-ds-line pt-5">
                            <h3 className="text-sm font-semibold">
                                Setel Ulang Kata Sandi
                            </h3>
                            <p className={`mt-1 ${text.muted}`}>
                                Untuk akun yang tidak dapat memakai pemulihan
                                lewat email. Sesi &ldquo;Ingat saya&rdquo; di
                                perangkat lain ikut diputus.
                            </p>

                            <Form
                                key={`sandi-${editing.id}`}
                                {...password.form(editing.id)}
                                resetOnSuccess
                                className="mt-4 space-y-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-4 sm:grid-cols-2">
                                            <Field
                                                label="Kata sandi baru"
                                                name="password"
                                                type="password"
                                                error={errors.password}
                                                required
                                            />
                                            <Field
                                                label="Ulangi kata sandi baru"
                                                name="password_confirmation"
                                                type="password"
                                                required
                                            />
                                        </div>
                                        <Button
                                            type="submit"
                                            variant="outline"
                                            disabled={processing}
                                        >
                                            Setel Ulang Kata Sandi
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </div>
                    </PanelFormulir>
                )}

                <div className="flex flex-wrap gap-3">
                    <select
                        value={filters.peran}
                        onChange={(event) =>
                            router.get(
                                index().url,
                                {
                                    ...filters,
                                    peran: event.target.value || undefined,
                                },
                                { preserveState: true },
                            )
                        }
                        aria-label="Saring berdasarkan peran"
                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option value="">Semua peran</option>
                        {roles.map((role) => (
                            <option key={role.value} value={role.value}>
                                {role.label}
                            </option>
                        ))}
                    </select>

                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            const value = new FormData(event.currentTarget).get(
                                'cari',
                            );
                            router.get(
                                index().url,
                                { ...filters, cari: value || undefined },
                                { preserveState: true },
                            );
                        }}
                    >
                        <SearchField
                            name="cari"
                            defaultValue={filters.cari}
                            placeholder="Cari nama atau email"
                        />
                    </form>
                </div>

                <DataTable
                    rows={users.data}
                    rowKey={(row) => row.id}
                    empty="Belum ada akun."
                    columns={[
                        {
                            header: 'Nama',
                            cell: (row) => (
                                <div>
                                    <p className="font-medium">{row.name}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {row.email}
                                    </p>
                                </div>
                            ),
                        },
                        {
                            header: 'Jabatan',
                            cell: (row) => row.jobTitle ?? '-',
                        },
                        {
                            header: 'Peran',
                            cell: (row) => (
                                <StatusBadge label={row.roleLabel} />
                            ),
                        },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={row.isActive ? 'Aktif' : 'Nonaktif'}
                                    tone={row.isActive ? 'success' : 'danger'}
                                />
                            ),
                        },
                        {
                            header: 'Login terakhir',
                            cell: (row) => row.lastLoginAt ?? 'Belum pernah',
                        },
                        {
                            header: 'Aksi',
                            className: 'text-right',
                            cell: (row) => (
                                <div className="flex justify-end gap-1">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setEditing(row);
                                            setCreating(false);
                                        }}
                                        className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-blue-600 transition-colors hover:bg-ds-blue-50"
                                    >
                                        Ubah
                                    </button>
                                    {row.id !== idSendiri && (
                                        <button
                                            type="button"
                                            onClick={() => {
                                                if (
                                                    confirm(
                                                        `Hapus akun "${row.name}" (${row.email})?\n\nRiwayat pendaftaran dan sertifikatnya tetap tersimpan, tetapi akun ini langsung tidak dapat masuk lagi.`,
                                                    )
                                                ) {
                                                    hapus(destroy(row.id).url, {
                                                        onSuccess: () =>
                                                            setEditing(null),
                                                    });
                                                }
                                            }}
                                            className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-rose-ink transition-colors hover:bg-ds-rose"
                                        >
                                            Hapus
                                        </button>
                                    )}
                                </div>
                            ),
                        },
                    ]}
                />

                <Pagination meta={users} />
            </div>
        </>
    );
}

function Field({
    label,
    name,
    type = 'text',
    defaultValue,
    error,
    required,
}: {
    label: string;
    name: string;
    type?: string;
    defaultValue?: string;
    error?: string;
    required?: boolean;
}) {
    return (
        <div className="grid gap-1.5">
            <Label htmlFor={name}>{label}</Label>
            <Input
                id={name}
                name={name}
                type={type}
                defaultValue={defaultValue}
                required={required}
            />
            <InputError message={error} />
        </div>
    );
}

UserIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Manajemen Akun', href: '/admin/pengguna' },
        ]}
    >
        {page}
    </AppLayout>
);
