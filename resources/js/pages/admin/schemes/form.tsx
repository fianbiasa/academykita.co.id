import { Form, Head, Link } from '@inertiajs/react';
import { Flash } from '@/components/admin/flash';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { index, store, update } from '@/routes/admin/schemes';

interface Option {
    value: string;
    label: string;
}

interface Scheme {
    id: number;
    training_field_id: number;
    code: string;
    name: string;
    name_en: string | null;
    slug: string;
    summary: string | null;
    description: string | null;
    target_audience: string | null;
    duration_days: number | null;
    duration_hours: number | null;
    delivery_modes: string[];
    certification_body: string;
    certificate_validity_months: number | null;
    base_price: string | null;
    is_featured: boolean;
    is_published: boolean;
    sort_order: number;
    meta_title: string | null;
    meta_description: string | null;
    thumbnail_path: string | null;
    brochure_path: string | null;
}

interface Props {
    scheme: Scheme | null;
    fields: { id: number; name: string }[];
    certificationBodies: Option[];
    deliveryModes: Option[];
}

export default function SchemeForm({
    scheme,
    fields,
    certificationBodies,
    deliveryModes,
}: Props) {
    const editing = scheme !== null;

    return (
        <>
            <Head
                title={
                    editing ? `Ubah ${scheme.name}` : 'Tambah Skema Pelatihan'
                }
            />

            <div className="flex flex-col gap-6 p-4">
                <Flash />

                <div>
                    <h1 className="text-xl font-semibold">
                        {editing
                            ? 'Ubah Skema Pelatihan'
                            : 'Tambah Skema Pelatihan'}
                    </h1>
                </div>

                <Form
                    {...(editing ? update.form(scheme.id) : store.form())}
                    className="max-w-3xl space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <section className="space-y-4 rounded-xl border p-5">
                                <h2 className="text-sm font-semibold">
                                    Identitas
                                </h2>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="code">Kode skema</Label>
                                        <Input
                                            id="code"
                                            name="code"
                                            defaultValue={scheme?.code ?? ''}
                                            required
                                        />
                                        <InputError message={errors.code} />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="training_field_id">
                                            Bidang pelatihan
                                        </Label>
                                        <select
                                            id="training_field_id"
                                            name="training_field_id"
                                            defaultValue={
                                                scheme?.training_field_id ?? ''
                                            }
                                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                            required
                                        >
                                            <option value="">
                                                Pilih bidang
                                            </option>
                                            {fields.map((field) => (
                                                <option
                                                    key={field.id}
                                                    value={field.id}
                                                >
                                                    {field.name}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={errors.training_field_id}
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="name">
                                            Nama (Indonesia)
                                        </Label>
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={scheme?.name ?? ''}
                                            required
                                        />
                                        <InputError message={errors.name} />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="name_en">
                                            Nama (Inggris)
                                        </Label>
                                        <Input
                                            id="name_en"
                                            name="name_en"
                                            defaultValue={scheme?.name_en ?? ''}
                                        />
                                        <InputError message={errors.name_en} />
                                    </div>
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="slug">Slug URL</Label>
                                    <Input
                                        id="slug"
                                        name="slug"
                                        defaultValue={scheme?.slug ?? ''}
                                        required
                                    />
                                    <InputError message={errors.slug} />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="summary">Ringkasan</Label>
                                    <Input
                                        id="summary"
                                        name="summary"
                                        defaultValue={scheme?.summary ?? ''}
                                    />
                                    <InputError message={errors.summary} />
                                </div>
                            </section>

                            <section className="space-y-4 rounded-xl border p-5">
                                <h2 className="text-sm font-semibold">
                                    Isi Program
                                </h2>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="description">
                                        Deskripsi lengkap (HTML)
                                    </Label>
                                    <textarea
                                        id="description"
                                        name="description"
                                        rows={8}
                                        defaultValue={scheme?.description ?? ''}
                                        className="rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                    />
                                    <InputError message={errors.description} />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="target_audience">
                                        Sasaran peserta
                                    </Label>
                                    <textarea
                                        id="target_audience"
                                        name="target_audience"
                                        rows={3}
                                        defaultValue={
                                            scheme?.target_audience ?? ''
                                        }
                                        className="rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                    />
                                    <InputError
                                        message={errors.target_audience}
                                    />
                                </div>
                            </section>

                            <section className="space-y-4 rounded-xl border p-5">
                                <h2 className="text-sm font-semibold">
                                    Pelaksanaan & Sertifikasi
                                </h2>

                                <div className="grid gap-4 sm:grid-cols-3">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="duration_days">
                                            Durasi (hari)
                                        </Label>
                                        <Input
                                            id="duration_days"
                                            name="duration_days"
                                            type="number"
                                            min={1}
                                            defaultValue={
                                                scheme?.duration_days ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.duration_days}
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="duration_hours">
                                            Jam pelajaran
                                        </Label>
                                        <Input
                                            id="duration_hours"
                                            name="duration_hours"
                                            type="number"
                                            min={1}
                                            defaultValue={
                                                scheme?.duration_hours ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.duration_hours}
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="base_price">
                                            Harga acuan
                                        </Label>
                                        <Input
                                            id="base_price"
                                            name="base_price"
                                            type="number"
                                            min={0}
                                            defaultValue={
                                                scheme?.base_price ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.base_price}
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="certification_body">
                                            Lembaga sertifikasi
                                        </Label>
                                        <select
                                            id="certification_body"
                                            name="certification_body"
                                            defaultValue={
                                                scheme?.certification_body ??
                                                'bnsp'
                                            }
                                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                        >
                                            {certificationBodies.map(
                                                (option) => (
                                                    <option
                                                        key={option.value}
                                                        value={option.value}
                                                    >
                                                        {option.label}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                        <InputError
                                            message={errors.certification_body}
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="certificate_validity_months">
                                            Masa berlaku sertifikat (bulan)
                                        </Label>
                                        <Input
                                            id="certificate_validity_months"
                                            name="certificate_validity_months"
                                            type="number"
                                            min={1}
                                            defaultValue={
                                                scheme?.certificate_validity_months ??
                                                ''
                                            }
                                        />
                                        <InputError
                                            message={
                                                errors.certificate_validity_months
                                            }
                                        />
                                    </div>
                                </div>

                                <fieldset className="grid gap-2">
                                    <legend className="text-sm font-medium">
                                        Metode pelaksanaan
                                    </legend>
                                    {deliveryModes.map((mode) => (
                                        <label
                                            key={mode.value}
                                            className="flex items-center gap-2 text-sm"
                                        >
                                            <input
                                                type="checkbox"
                                                name="delivery_modes[]"
                                                value={mode.value}
                                                defaultChecked={scheme?.delivery_modes?.includes(
                                                    mode.value,
                                                )}
                                                className="size-4 rounded border-input"
                                            />
                                            {mode.label}
                                        </label>
                                    ))}
                                    <InputError
                                        message={errors.delivery_modes}
                                    />
                                </fieldset>
                            </section>

                            <section className="space-y-4 rounded-xl border p-5">
                                <h2 className="text-sm font-semibold">
                                    Berkas
                                </h2>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="thumbnail">
                                            Gambar sampul
                                        </Label>
                                        {scheme?.thumbnail_path && (
                                            <img
                                                src={`/storage/${scheme.thumbnail_path}`}
                                                alt="Sampul saat ini"
                                                width={320}
                                                height={180}
                                                loading="lazy"
                                                className="aspect-video w-40 rounded-md object-cover"
                                            />
                                        )}
                                        <Input
                                            id="thumbnail"
                                            name="thumbnail"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                        />
                                        <p className="text-xs text-muted-foreground">
                                            JPG, PNG, atau WebP. Maksimal 3 MB.
                                        </p>
                                        <InputError
                                            message={errors.thumbnail}
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="brochure">
                                            Brosur PDF
                                        </Label>
                                        {scheme?.brochure_path && (
                                            <a
                                                href={`/storage/${scheme.brochure_path}`}
                                                className="text-sm underline"
                                            >
                                                Brosur saat ini
                                            </a>
                                        )}
                                        <Input
                                            id="brochure"
                                            name="brochure"
                                            type="file"
                                            accept="application/pdf"
                                        />
                                        <p className="text-xs text-muted-foreground">
                                            PDF. Maksimal 10 MB.
                                        </p>
                                        <InputError message={errors.brochure} />
                                    </div>
                                </div>
                            </section>

                            <section className="space-y-4 rounded-xl border p-5">
                                <h2 className="text-sm font-semibold">
                                    Publikasi & SEO
                                </h2>

                                <div className="flex flex-wrap gap-6">
                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox
                                            name="is_published"
                                            defaultChecked={
                                                scheme?.is_published
                                            }
                                            value="1"
                                        />
                                        Terbitkan di situs publik
                                    </label>
                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox
                                            name="is_featured"
                                            defaultChecked={scheme?.is_featured}
                                            value="1"
                                        />
                                        Tampilkan sebagai unggulan
                                    </label>
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="meta_title">
                                        Meta title
                                    </Label>
                                    <Input
                                        id="meta_title"
                                        name="meta_title"
                                        defaultValue={scheme?.meta_title ?? ''}
                                    />
                                    <InputError message={errors.meta_title} />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="meta_description">
                                        Meta description
                                    </Label>
                                    <textarea
                                        id="meta_description"
                                        name="meta_description"
                                        rows={2}
                                        defaultValue={
                                            scheme?.meta_description ?? ''
                                        }
                                        className="rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                    />
                                    <InputError
                                        message={errors.meta_description}
                                    />
                                </div>
                            </section>

                            <div className="flex gap-3">
                                <Button type="submit" disabled={processing}>
                                    {editing
                                        ? 'Simpan Perubahan'
                                        : 'Buat Skema'}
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

SchemeForm.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Skema Pelatihan', href: '/admin/skema' },
        ]}
    >
        {page}
    </AppLayout>
);
