import { Form, Head, usePage } from '@inertiajs/react';
import { FileSpreadsheet, Info, UserPlus } from 'lucide-react';
import { Flash } from '@/components/admin/flash';
import {
    SelectField,
    TextAreaField,
    TextField,
} from '@/components/admin/resource-field';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { formatRupiah } from '@/lib/format';
import { importMethod, store } from '@/routes/admin/enrollments/manual';

interface BatchOption {
    id: number;
    label: string;
    startDate: string;
    quota: number;
    price: string;
}

interface Props {
    batches: BatchOption[];
    companies: { id: number; name: string }[];
}

interface ImportFailure {
    line: number;
    email: string;
    reason: string;
}

export default function ManualEnrollment({ batches, companies }: Props) {
    const { importFailures } = usePage<{
        importFailures?: ImportFailure[];
    }>().props;

    const batchOptions = batches.map((batch) => ({
        value: String(batch.id),
        label: `${batch.label} · mulai ${batch.startDate} · ${formatRupiah(batch.price)}`,
    }));

    const companyOptions = [
        { value: '', label: '— Tidak ada —' },
        ...companies.map((company) => ({
            value: String(company.id),
            label: company.name,
        })),
    ];

    return (
        <>
            <Head title="Pendaftaran Manual" />

            <div className={layout.page}>
                <Flash />

                <div>
                    <h1 className={text.pageTitle}>Pendaftaran Manual</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Untuk peserta in-house dan susulan yang tidak mendaftar
                        sendiri lewat situs.
                    </p>
                </div>

                <div className="flex gap-3 rounded-lg border border-sky-200 bg-sky-50 p-4 dark:border-sky-900 dark:bg-sky-950/40">
                    <Info
                        className="mt-0.5 size-4 shrink-0 text-sky-700 dark:text-sky-400"
                        aria-hidden
                    />
                    <div className="text-sm text-sky-900 dark:text-sky-200">
                        <p>
                            Akun peserta dibuatkan otomatis bila emailnya belum
                            terdaftar. Kata sandinya tidak pernah ditampilkan —
                            minta peserta menggunakan{' '}
                            <strong>Lupa kata sandi</strong> untuk menetapkannya
                            sendiri.
                        </p>
                        <p className="mt-1.5">
                            Pendaftaran manual boleh melebihi kuota dan tetap
                            diterima walau pendaftaran batch sudah ditutup.
                        </p>
                    </div>
                </div>

                {batches.length === 0 && (
                    <p className="rounded-md bg-amber-100 px-4 py-3 text-sm text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                        Belum ada batch yang masih berjalan. Buat batch terlebih
                        dahulu di menu Batch &amp; Jadwal.
                    </p>
                )}

                {importFailures && importFailures.length > 0 && (
                    <section className="rounded-lg border border-amber-300 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950/40">
                        <p className="text-sm font-semibold text-amber-900 dark:text-amber-200">
                            {importFailures.length} baris tidak dapat
                            didaftarkan
                        </p>
                        <ul className="mt-2 space-y-1">
                            {importFailures.map((failure) => (
                                <li
                                    key={`${failure.line}-${failure.email}`}
                                    className="text-sm text-amber-900 dark:text-amber-200"
                                >
                                    <span className="font-mono text-xs">
                                        Baris {failure.line}
                                    </span>
                                    {failure.email && ` · ${failure.email}`} —{' '}
                                    {failure.reason}
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                <div className="grid gap-6 lg:grid-cols-2">
                    <section className={`${surface.card} p-5`}>
                        <div className="flex items-center gap-2">
                            <UserPlus
                                className="size-4 text-muted-foreground"
                                aria-hidden
                            />
                            <h2 className={text.sectionTitle}>Satu Peserta</h2>
                        </div>

                        <Form
                            {...store.form()}
                            resetOnSuccess
                            className="mt-4 space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <SelectField
                                        name="batch_id"
                                        label="Batch"
                                        options={batchOptions}
                                        error={errors.batch_id}
                                        required
                                    />
                                    <TextField
                                        name="name"
                                        label="Nama peserta"
                                        error={errors.name}
                                        required
                                    />
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <TextField
                                            name="email"
                                            label="Email"
                                            type="email"
                                            error={errors.email}
                                            required
                                        />
                                        <TextField
                                            name="phone"
                                            label="Telepon"
                                            error={errors.phone}
                                        />
                                    </div>
                                    <SelectField
                                        name="company_id"
                                        label="Perusahaan"
                                        options={companyOptions}
                                        error={errors.company_id}
                                    />
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <TextField
                                            name="price"
                                            label="Harga (kosongkan = harga batch)"
                                            type="number"
                                            min={0}
                                            error={errors.price}
                                        />
                                        <TextField
                                            name="discount_amount"
                                            label="Potongan"
                                            type="number"
                                            min={0}
                                            error={errors.discount_amount}
                                        />
                                    </div>
                                    <TextField
                                        name="discount_note"
                                        label="Alasan potongan"
                                        error={errors.discount_note}
                                    />
                                    <TextAreaField
                                        name="notes"
                                        label="Catatan"
                                        rows={2}
                                        error={errors.notes}
                                    />
                                    <Button
                                        type="submit"
                                        disabled={
                                            processing || batches.length === 0
                                        }
                                    >
                                        Daftarkan Peserta
                                    </Button>
                                </>
                            )}
                        </Form>
                    </section>

                    <section className={`${surface.card} p-5`}>
                        <div className="flex items-center gap-2">
                            <FileSpreadsheet
                                className="size-4 text-muted-foreground"
                                aria-hidden
                            />
                            <h2 className={text.sectionTitle}>
                                Impor Massal (CSV)
                            </h2>
                        </div>

                        <div className="mt-3 rounded-lg border bg-muted/40 p-4 text-sm">
                            <p className={text.label}>Format berkas</p>
                            <p className="mt-1.5 text-muted-foreground">
                                Baris pertama adalah judul kolom. Wajib ada{' '}
                                <code>nama</code> dan <code>email</code>;{' '}
                                <code>telepon</code>, <code>perusahaan</code>,
                                dan <code>catatan</code> bersifat pilihan.
                            </p>
                            <pre className="mt-2 overflow-x-auto rounded bg-background p-2 text-xs">
                                nama,email,telepon{'\n'}
                                Budi Santoso,budi@contoh.co.id,081234567890
                            </pre>
                            <p className="mt-2 text-xs text-muted-foreground">
                                Pemisah titik koma dari Excel juga diterima.
                                Maksimal 500 baris per berkas.
                            </p>
                        </div>

                        <Form
                            {...importMethod.form()}
                            className="mt-4 space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <SelectField
                                        name="batch_id"
                                        label="Batch"
                                        options={batchOptions}
                                        error={errors.batch_id}
                                        required
                                    />
                                    <SelectField
                                        name="company_id"
                                        label="Perusahaan (berlaku untuk semua baris)"
                                        options={companyOptions}
                                        error={errors.company_id}
                                    />
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="file">Berkas CSV</Label>
                                        <input
                                            id="file"
                                            name="file"
                                            type="file"
                                            accept=".csv,text/csv,text/plain"
                                            required
                                            className="block w-full rounded-md border px-3 py-2 text-sm file:mr-3 file:rounded file:border-0 file:bg-muted file:px-3 file:py-1 file:text-sm"
                                        />
                                        {errors.file && (
                                            <p className="text-xs text-rose-600">
                                                {errors.file}
                                            </p>
                                        )}
                                    </div>
                                    <Button
                                        type="submit"
                                        disabled={
                                            processing || batches.length === 0
                                        }
                                    >
                                        Impor Peserta
                                    </Button>
                                </>
                            )}
                        </Form>
                    </section>
                </div>
            </div>
        </>
    );
}

ManualEnrollment.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Pendaftaran', href: '/admin/pendaftaran' },
            { title: 'Manual', href: '/admin/pendaftaran/manual' },
        ]}
    >
        {page}
    </AppLayout>
);
