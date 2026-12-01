import { Form, Head, Link } from '@inertiajs/react';
import { Flash } from '@/components/admin/flash';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { index, store, update } from '@/routes/admin/batches';
import { layout, surface, text } from '@/lib/theme';
import { Input } from '@/components/ui/input';

interface Option {
    value: string;
    label: string;
}

interface Batch {
    id: number;
    training_scheme_id: number;
    code: string;
    title: string | null;
    delivery_mode: string;
    location_name: string | null;
    address: string | null;
    maps_url: string | null;
    online_meeting_url: string | null;
    start_date: string;
    end_date: string;
    registration_closes_at: string | null;
    quota: number;
    min_participants: number | null;
    price: string;
    early_bird_price: string | null;
    early_bird_until: string | null;
    status: string;
    notes: string | null;
}

interface Props {
    batch: Batch | null;
    schemes: { id: number; name: string; code: string }[];
    deliveryModes: Option[];
    statuses: Option[];
}

export default function BatchForm({
    batch,
    schemes,
    deliveryModes,
    statuses,
}: Props) {
    const editing = batch !== null;

    return (
        <>
            <Head title={editing ? `Ubah ${batch.code}` : 'Tambah Batch'} />

            <div className={`${layout.page}`}>
                <Flash />

                <h1 className={`${text.pageTitle}`}>
                    {editing ? 'Ubah Batch' : 'Tambah Batch'}
                </h1>

                <Form
                    {...(editing ? update.form(batch.id) : store.form())}
                    className="max-w-3xl space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className="text-sm font-semibold">
                                    Program & Identitas
                                </h2>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="training_scheme_id">
                                            Skema pelatihan
                                        </Label>
                                        <select
                                            id="training_scheme_id"
                                            name="training_scheme_id"
                                            defaultValue={
                                                batch?.training_scheme_id ?? ''
                                            }
                                            required
                                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                        >
                                            <option value="">
                                                Pilih skema
                                            </option>
                                            {schemes.map((scheme) => (
                                                <option
                                                    key={scheme.id}
                                                    value={scheme.id}
                                                >
                                                    {scheme.code} —{' '}
                                                    {scheme.name}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={errors.training_scheme_id}
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="code">Kode batch</Label>
                                        {/*
                                            Pengisi otomatis dimatikan.
                                            Kode batch bukan data pribadi
                                            yang pantas diingat peramban,
                                            dan pengelola sandi menempelkan
                                            ikonnya sendiri di dalam kolom
                                            — menimpa awal teks yang sedang
                                            diketik staf.
                                        */}
                                        <Input
                                            id="code"
                                            name="code"
                                            defaultValue={batch?.code ?? ''}
                                            autoComplete="off"
                                            data-1p-ignore
                                            data-lpignore="true"
                                            required
                                        />
                                        <InputError message={errors.code} />
                                    </div>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="status">Status</Label>
                                        <select
                                            id="status"
                                            name="status"
                                            defaultValue={
                                                batch?.status ?? 'draft'
                                            }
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
                                        <InputError message={errors.status} />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="delivery_mode">
                                            Metode pelaksanaan
                                        </Label>
                                        <select
                                            id="delivery_mode"
                                            name="delivery_mode"
                                            defaultValue={
                                                batch?.delivery_mode ??
                                                'offline'
                                            }
                                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                        >
                                            {deliveryModes.map((mode) => (
                                                <option
                                                    key={mode.value}
                                                    value={mode.value}
                                                >
                                                    {mode.label}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={errors.delivery_mode}
                                        />
                                    </div>
                                </div>
                            </section>

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className="text-sm font-semibold">
                                    Waktu & Lokasi
                                </h2>

                                <div className="grid gap-4 sm:grid-cols-3">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="start_date">
                                            Tanggal mulai
                                        </Label>
                                        <Input
                                            id="start_date"
                                            name="start_date"
                                            type="date"
                                            defaultValue={
                                                batch?.start_date ?? ''
                                            }
                                            required
                                        />
                                        <InputError
                                            message={errors.start_date}
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="end_date">
                                            Tanggal selesai
                                        </Label>
                                        <Input
                                            id="end_date"
                                            name="end_date"
                                            type="date"
                                            defaultValue={batch?.end_date ?? ''}
                                            required
                                        />
                                        <InputError message={errors.end_date} />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="registration_closes_at">
                                            Batas pendaftaran
                                        </Label>
                                        <Input
                                            id="registration_closes_at"
                                            name="registration_closes_at"
                                            type="date"
                                            defaultValue={
                                                batch?.registration_closes_at ??
                                                ''
                                            }
                                        />
                                        <InputError
                                            message={
                                                errors.registration_closes_at
                                            }
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="location_name">
                                        Nama lokasi
                                    </Label>
                                    <Input
                                        id="location_name"
                                        name="location_name"
                                        defaultValue={
                                            batch?.location_name ?? ''
                                        }
                                    />
                                    <InputError
                                        message={errors.location_name}
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="address">Alamat</Label>
                                    <textarea
                                        id="address"
                                        name="address"
                                        rows={2}
                                        defaultValue={batch?.address ?? ''}
                                        className="rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                    />
                                    <InputError message={errors.address} />
                                </div>
                            </section>

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className="text-sm font-semibold">
                                    Kuota & Harga
                                </h2>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="quota">
                                            Kuota peserta
                                        </Label>
                                        <Input
                                            id="quota"
                                            name="quota"
                                            type="number"
                                            min={1}
                                            defaultValue={batch?.quota ?? ''}
                                            required
                                        />
                                        <InputError message={errors.quota} />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="min_participants">
                                            Peserta minimum
                                        </Label>
                                        <Input
                                            id="min_participants"
                                            name="min_participants"
                                            type="number"
                                            min={1}
                                            defaultValue={
                                                batch?.min_participants ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.min_participants}
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-3">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="price">Harga</Label>
                                        <Input
                                            id="price"
                                            name="price"
                                            type="number"
                                            inputMode="numeric"
                                            min={0}
                                            step={1000}
                                            defaultValue={batch?.price ?? ''}
                                            required
                                        />
                                        <InputError message={errors.price} />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="early_bird_price">
                                            Harga early bird
                                        </Label>
                                        <Input
                                            id="early_bird_price"
                                            name="early_bird_price"
                                            type="number"
                                            inputMode="numeric"
                                            min={0}
                                            step={1000}
                                            defaultValue={
                                                batch?.early_bird_price ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.early_bird_price}
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="early_bird_until">
                                            Berlaku sampai
                                        </Label>
                                        <Input
                                            id="early_bird_until"
                                            name="early_bird_until"
                                            type="date"
                                            defaultValue={
                                                batch?.early_bird_until ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.early_bird_until}
                                        />
                                    </div>
                                </div>
                            </section>

                            <div className="flex gap-3">
                                <Button type="submit" disabled={processing}>
                                    {editing
                                        ? 'Simpan Perubahan'
                                        : 'Buat Batch'}
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={index()}>Batal</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

BatchForm.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Batch & Jadwal', href: '/admin/batch' },
        ]}
    >
        {page}
    </AppLayout>
);
