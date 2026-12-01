import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { mediaUrl } from '@/lib/media';
import { ImageHint } from '@/components/admin/image-hint';
import { RichTextField } from '@/components/admin/rich-text-field';
import { Flash } from '@/components/admin/flash';
import { CheckboxField } from '@/components/admin/resource-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { index, store, update } from '@/routes/admin/schemes';
import { layout, surface, text } from '@/lib/theme';
import { Input } from '@/components/ui/input';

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
    certification_body_id: number | null;
    certificate_validity_months: number | null;
    base_price: string | null;
    is_featured: boolean;
    is_published: boolean;
    sort_order: number;
    meta_title: string | null;
    meta_description: string | null;
    learning_outcomes: string[] | null;
    learning_outcomes_en: string[] | null;
    requirements: string[] | null;
    thumbnail_path: string | null;
    brochure_path: string | null;
}

interface Props {
    scheme: Scheme | null;
    fields: { id: number; name: string }[];
    certificationBodies: { value: number; label: string }[];
    deliveryModes: Option[];
}

/**
 * Daftar unit kurikulum, berpasangan Indonesia–Inggris.
 *
 * Dicetak di lampiran sertifikat, dan alumni membawanya melamar ke
 * perusahaan asing — karena itu kedua bahasanya diisi berdampingan,
 * bukan di dua tempat terpisah yang mudah tertinggal sebelah.
 *
 * Barisnya tersimpan menurut urutan: baris Indonesia ke-3 berpasangan
 * dengan baris Inggris ke-3. Karena itu barisnya ditambah dan dihapus
 * berpasangan pula, tidak sendiri-sendiri.
 */
/**
 * Persyaratan yang harus dipenuhi calon peserta.
 *
 * Divalidasi server sejak lama tetapi tidak pernah punya kolom isian,
 * sehingga nilainya kosong di seluruh skema — dan halaman publik
 * menampilkan bagian persyaratan yang tak pernah berisi apa pun.
 *
 * Satu bahasa saja, tidak seperti kurikulum: persyaratan dibaca calon
 * peserta sebelum mendaftar, bukan dicetak di sertifikat yang dibawa
 * melamar ke perusahaan asing.
 */
function Persyaratan({ nilai, error }: { nilai: string[]; error?: string }) {
    const [baris, setBaris] = useState<number[]>(
        Array.from({ length: Math.max(nilai.length, 1) }, (_, i) => i),
    );

    return (
        <div className="grid gap-2">
            <Label>Persyaratan peserta</Label>
            <p className="text-xs text-muted-foreground">
                Tampil di halaman skema. Satu baris satu syarat.
            </p>

            <div className="mt-1 grid gap-2">
                {baris.map((kunci, i) => (
                    <div key={kunci} className="flex items-start gap-2">
                        <span className="w-6 shrink-0 pt-2.5 text-xs text-muted-foreground">
                            {i + 1}.
                        </span>
                        <Input
                            name="requirements[]"
                            defaultValue={nilai[i] ?? ''}
                            placeholder="Minimal lulusan SMA/SMK sederajat"
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() =>
                                setBaris((kini) =>
                                    kini.length === 1
                                        ? kini
                                        : kini.filter((k) => k !== kunci),
                                )
                            }
                            aria-label={`Hapus syarat ${i + 1}`}
                        >
                            ×
                        </Button>
                    </div>
                ))}
            </div>

            <div>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() =>
                        setBaris((kini) => [...kini, Math.max(...kini, -1) + 1])
                    }
                >
                    Tambah syarat
                </Button>
            </div>

            <InputError message={error} />
        </div>
    );
}

function Kurikulum({
    id,
    en,
    error,
}: {
    id: string[];
    en: string[];
    error?: string;
}) {
    const awal = Math.max(id.length, en.length, 1);
    const [baris, setBaris] = useState<number[]>(
        Array.from({ length: awal }, (_, i) => i),
    );

    return (
        <div className="grid gap-2">
            <Label>Kurikulum pelatihan</Label>
            <p className="text-xs text-muted-foreground">
                Dicetak sebagai lampiran sertifikat. Kolom Inggris boleh
                dikosongkan — unitnya tetap tercetak.
            </p>

            <div className="mt-1 grid gap-2">
                {baris.map((kunci, i) => (
                    <div key={kunci} className="flex items-start gap-2">
                        <span className="w-6 shrink-0 pt-2.5 text-xs text-muted-foreground">
                            {i + 1}.
                        </span>
                        <Input
                            name="learning_outcomes[]"
                            defaultValue={id[i] ?? ''}
                            placeholder="Merancang Strategi Pengendalian Risiko K3"
                        />
                        <Input
                            name="learning_outcomes_en[]"
                            defaultValue={en[i] ?? ''}
                            placeholder="Designing OHS Risk Control Strategies"
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() =>
                                setBaris((kini) =>
                                    kini.length === 1
                                        ? kini
                                        : kini.filter((k) => k !== kunci),
                                )
                            }
                            aria-label={`Hapus unit ${i + 1}`}
                        >
                            ×
                        </Button>
                    </div>
                ))}
            </div>

            <div>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() =>
                        setBaris((kini) => [...kini, Math.max(...kini, -1) + 1])
                    }
                >
                    Tambah unit
                </Button>
            </div>

            <InputError message={error} />
        </div>
    );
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

            <div className={`${layout.page}`}>
                <Flash />

                <div>
                    <h1 className={`${text.pageTitle}`}>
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
                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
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

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className="text-sm font-semibold">
                                    Isi Program
                                </h2>

                                <RichTextField
                                    name="description"
                                    label="Deskripsi lengkap"
                                    defaultValue={scheme?.description ?? ''}
                                    error={errors.description}
                                />

                                <Persyaratan
                                    nilai={scheme?.requirements ?? []}
                                    error={errors.requirements}
                                />

                                <Kurikulum
                                    id={scheme?.learning_outcomes ?? []}
                                    en={scheme?.learning_outcomes_en ?? []}
                                    error={
                                        errors.learning_outcomes ??
                                        errors.learning_outcomes_en
                                    }
                                />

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

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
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
                                        <Label htmlFor="certification_body_id">
                                            Lembaga sertifikasi
                                        </Label>
                                        <select
                                            id="certification_body_id"
                                            name="certification_body_id"
                                            defaultValue={
                                                scheme?.certification_body_id ??
                                                certificationBodies[0]?.value
                                            }
                                            required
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
                                            message={
                                                errors.certification_body_id
                                            }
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

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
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
                                                src={
                                                    mediaUrl(
                                                        scheme.thumbnail_path,
                                                    ) ?? ''
                                                }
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
                                        <ImageHint
                                            lebar={1200}
                                            tinggi={675}
                                            maksMb={3}
                                        />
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
                                                href={
                                                    mediaUrl(
                                                        scheme.brochure_path,
                                                    ) ?? ''
                                                }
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

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className="text-sm font-semibold">
                                    Publikasi & SEO
                                </h2>

                                <div className="flex flex-wrap gap-6">
                                    <CheckboxField
                                        name="is_published"
                                        label="Terbitkan di situs publik"
                                        defaultChecked={scheme?.is_published}
                                    />
                                    <CheckboxField
                                        name="is_featured"
                                        label="Tampilkan sebagai unggulan"
                                        defaultChecked={scheme?.is_featured}
                                    />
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
