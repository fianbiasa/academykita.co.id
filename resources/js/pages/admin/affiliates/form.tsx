import { Form, Head, Link } from '@inertiajs/react';
import {
    Statistik,
    type StatistikData,
} from '@/components/affiliate/statistics';
import { DataTable } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import {
    SelectField,
    TextAreaField,
    TextField,
} from '@/components/admin/resource-field';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { index, store, update } from '@/routes/admin/affiliates';
import { store as storeRate } from '@/routes/admin/affiliates/rates';
import { layout, surface, text } from '@/lib/theme';

interface AffiliateData {
    id: number;
    code: string;
    name: string | null;
    email: string | null;
    phone: string | null;
    business_name: string | null;
    commission_rate: string | null;
    status: string;
    notes: string | null;
    referralUrl: string;
}

interface Props {
    affiliate: AffiliateData | null;
    suggestedCode: string;
    schemes: { value: number; label: string }[];
    rates: { id: number; commissionableId: number; rate: string }[];
    canSetRate: boolean;
    /** Prop tertunda; null pada layar tambah afiliat. */
    statistics?: StatistikData | null;
}

export default function AffiliateForm({
    affiliate,
    suggestedCode,
    schemes,
    rates,
    canSetRate,
    statistics,
}: Props) {
    const editing = affiliate !== null;

    return (
        <>
            <Head
                title={editing ? `Ubah ${affiliate.code}` : 'Tambah Afiliat'}
            />

            <div className={`${layout.page}`}>
                <Flash />

                <div>
                    <h1 className={`${text.pageTitle}`}>
                        {editing
                            ? `Afiliat ${affiliate.code}`
                            : 'Tambah Afiliat'}
                    </h1>
                    <p className={`mt-1 ${text.muted}`}>
                        {editing
                            ? 'Program khusus undangan — ubah data, tarif, dan status keaktifan di sini.'
                            : 'Isi email orangnya. Bila emailnya sudah punya akun — peserta, mentor, siapa pun — profil afiliat ditempelkan ke akun itu dan kata sandinya tidak diubah. Bila belum, akun baru dibuat dan tautan pembuatan kata sandi dikirim ke emailnya.'}
                    </p>
                </div>

                {editing && (
                    <section className="rounded-xl border bg-kita-navy-50 p-5">
                        <h2 className="text-sm font-semibold">
                            Tautan rujukan
                        </h2>
                        <p className="mt-2 font-mono text-sm break-all">
                            {affiliate.referralUrl}
                        </p>
                        <p className="mt-2 text-xs text-muted-foreground">
                            Berlaku pada halaman mana pun — cukup tambahkan{' '}
                            <code>?ref={affiliate.code}</code> ke alamat yang
                            ingin dibagikan.
                        </p>
                    </section>
                )}

                {editing && (
                    <section className="space-y-4">
                        <h2 className={`${text.sectionTitle}`}>
                            Statistik 30 hari
                        </h2>
                        {statistics ? (
                            <Statistik data={statistics} />
                        ) : (
                            <div className="grid gap-4 sm:grid-cols-4">
                                {[0, 1, 2, 3].map((i) => (
                                    <div
                                        key={i}
                                        className="h-24 animate-pulse rounded-xl border bg-muted"
                                    />
                                ))}
                            </div>
                        )}
                    </section>
                )}

                <Form
                    {...(editing ? update.form(affiliate.id) : store.form())}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className="text-sm font-semibold">
                                    Identitas
                                </h2>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <TextField
                                        name="name"
                                        label="Nama afiliat"
                                        defaultValue={affiliate?.name}
                                        error={errors.name}
                                        required
                                    />
                                    <TextField
                                        name="email"
                                        label="Email"
                                        type="email"
                                        defaultValue={affiliate?.email}
                                        error={errors.email}
                                        required
                                    />
                                </div>
                                {!editing && (
                                    <p className="-mt-1 text-xs text-muted-foreground">
                                        Email yang sudah punya akun bukan
                                        masalah — justru begitulah cara
                                        menjadikan peserta atau mentor yang
                                        sudah terdaftar sebagai afiliat. Nama
                                        dan telepon di atas hanya dipakai bila
                                        akunnya memang belum ada.
                                    </p>
                                )}

                                <div className="grid gap-4 sm:grid-cols-3">
                                    <TextField
                                        name="phone"
                                        label="Telepon"
                                        defaultValue={affiliate?.phone}
                                        error={errors.phone}
                                    />
                                    <TextField
                                        name="business_name"
                                        label="Nama usaha"
                                        defaultValue={affiliate?.business_name}
                                        error={errors.business_name}
                                    />
                                    <TextField
                                        name="code"
                                        label="Kode rujukan"
                                        defaultValue={
                                            affiliate?.code ?? suggestedCode
                                        }
                                        error={errors.code}
                                        required
                                    />
                                </div>
                                <p className="-mt-1 text-xs text-muted-foreground">
                                    Kode ikut masuk ke alamat tautan dan sering
                                    dibacakan lewat telepon. Hindari mengubahnya
                                    setelah afiliat mulai membagikan tautannya —
                                    tautan lama akan berhenti dikenali.
                                </p>
                            </section>

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className="text-sm font-semibold">
                                    Komisi & Status
                                </h2>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    {canSetRate ? (
                                        <TextField
                                            name="commission_rate"
                                            label="Tarif khusus (%)"
                                            type="number"
                                            min={0}
                                            max={100}
                                            defaultValue={
                                                affiliate?.commission_rate
                                            }
                                            error={errors.commission_rate}
                                        />
                                    ) : (
                                        <div className="rounded-md border border-dashed px-3 py-2 text-xs text-muted-foreground">
                                            Tarif komisi hanya dapat diubah
                                            Owner.
                                        </div>
                                    )}
                                    <SelectField
                                        name="status"
                                        label="Status"
                                        defaultValue={
                                            affiliate?.status ?? 'active'
                                        }
                                        options={[
                                            {
                                                value: 'active',
                                                label: 'Aktif',
                                            },
                                            {
                                                value: 'suspended',
                                                label: 'Ditangguhkan',
                                            },
                                        ]}
                                        error={errors.status}
                                    />
                                </div>
                                <p className="-mt-1 text-xs text-muted-foreground">
                                    Kosongkan tarif khusus agar afiliat ini
                                    mengikuti tarif per skema, lalu tarif bawaan
                                    sistem. Menangguhkan akun menghentikan
                                    rujukan dan komisi baru, tetapi tidak
                                    menyita saldo yang sudah menjadi haknya.
                                </p>

                                <TextAreaField
                                    name="notes"
                                    label="Catatan internal"
                                    rows={3}
                                    defaultValue={affiliate?.notes}
                                    error={errors.notes}
                                />
                            </section>

                            <div className="flex gap-3">
                                <Button type="submit" disabled={processing}>
                                    {editing ? 'Simpan' : 'Buat Akun Afiliat'}
                                </Button>
                                <Button type="button" variant="outline" asChild>
                                    <Link href={index()}>Batal</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>

                {editing && canSetRate && (
                    <section className={`space-y-4 ${surface.card} p-5`}>
                        <div>
                            <h2 className="text-sm font-semibold">
                                Tarif khusus per skema
                            </h2>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Menimpa tarif khusus afiliat di atas, hanya
                                untuk skema yang dipilih. Kosongkan nilainya
                                untuk menghapus pengecualian.
                            </p>
                        </div>

                        <Form {...storeRate.form()} className="space-y-3">
                            {({ processing, errors }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="affiliate_id"
                                        value={affiliate.id}
                                    />
                                    <div className="grid gap-4 sm:grid-cols-[2fr_1fr_auto] sm:items-end">
                                        <SelectField
                                            name="scheme_id"
                                            label="Skema pelatihan"
                                            options={schemes.map((scheme) => ({
                                                value: String(scheme.value),
                                                label: scheme.label,
                                            }))}
                                            error={errors.scheme_id}
                                        />
                                        <TextField
                                            name="rate"
                                            label="Tarif (%)"
                                            type="number"
                                            min={0}
                                            max={100}
                                            error={errors.rate}
                                        />
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Simpan Tarif
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>

                        <DataTable
                            rows={rates}
                            rowKey={(row) => row.id}
                            empty="Belum ada tarif khusus per skema untuk afiliat ini."
                            columns={[
                                {
                                    header: 'Skema',
                                    cell: (row) =>
                                        schemes.find(
                                            (s) =>
                                                s.value ===
                                                row.commissionableId,
                                        )?.label ?? `#${row.commissionableId}`,
                                },
                                {
                                    header: 'Tarif',
                                    cell: (row) => `${row.rate}%`,
                                },
                            ]}
                        />
                    </section>
                )}
            </div>
        </>
    );
}

AffiliateForm.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Afiliasi', href: '/admin/afiliasi' },
        ]}
    >
        {page}
    </AppLayout>
);
