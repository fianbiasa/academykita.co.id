import { Form, Head, Link } from '@inertiajs/react';
import { ImageHint } from '@/components/admin/image-hint';
import { RichTextField } from '@/components/admin/rich-text-field';
import { Flash } from '@/components/admin/flash';
import {
    CheckboxField,
    SelectField,
    TextAreaField,
    TextField,
} from '@/components/admin/resource-field';
import InputError from '@/components/input-error';
import { MediaImage } from '@/components/public/media-image';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { builder, index, store, update } from '@/routes/admin/courses';
import { layout, surface, text } from '@/lib/theme';
import { Input } from '@/components/ui/input';

interface Option {
    value: string;
    label: string;
}

interface Course {
    id: number;
    training_scheme_id: number | null;
    title: string;
    slug: string;
    summary: string | null;
    description: string | null;
    level: string;
    estimated_minutes: number | null;
    access_type: string;
    price: string | null;
    access_duration_days: number | null;
    passing_score: number | null;
    requires_sequential: boolean;
    is_published: boolean;
    thumbnail_path: string | null;
}

interface Props {
    course: Course | null;
    schemes: { id: number; name: string }[];
    levels: Option[];
    accessTypes: Option[];
}

export default function CourseForm({
    course,
    schemes,
    levels,
    accessTypes,
}: Props) {
    const editing = course !== null;

    return (
        <>
            <Head title={editing ? `Ubah ${course.title}` : 'Tambah Kelas'} />

            <div className={`${layout.page}`}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className={`${text.pageTitle}`}>
                        {editing ? 'Ubah Kelas Online' : 'Tambah Kelas Online'}
                    </h1>
                    <div className="flex items-center gap-4">
                        {editing && (
                            <Link
                                href={builder(course.id)}
                                className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-blue-600 transition-colors hover:bg-ds-blue-50"
                            >
                                Susun modul &amp; pelajaran
                            </Link>
                        )}
                        <Link
                            href={index()}
                            className={`${text.muted} hover:underline`}
                        >
                            Kembali ke daftar
                        </Link>
                    </div>
                </div>

                <Form
                    {...(editing ? update.form(course.id) : store.form())}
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
                                    <TextField
                                        name="title"
                                        label="Judul kelas"
                                        defaultValue={course?.title}
                                        error={errors.title}
                                        required
                                    />
                                    <TextField
                                        name="slug"
                                        label="Slug"
                                        defaultValue={course?.slug}
                                        error={errors.slug}
                                        required
                                    />
                                    <SelectField
                                        name="training_scheme_id"
                                        label="Skema pelatihan"
                                        placeholder="Berdiri sendiri (tanpa skema)"
                                        defaultValue={
                                            course?.training_scheme_id ?? ''
                                        }
                                        options={schemes.map((scheme) => ({
                                            value: scheme.id,
                                            label: scheme.name,
                                        }))}
                                        error={errors.training_scheme_id}
                                    />
                                    <SelectField
                                        name="level"
                                        label="Tingkat"
                                        defaultValue={course?.level ?? 'dasar'}
                                        options={levels}
                                        error={errors.level}
                                    />
                                </div>

                                <p className="text-xs text-muted-foreground">
                                    Kelas yang tertaut skema akan terbuka
                                    otomatis bagi peserta batch skema itu begitu
                                    pendaftarannya diverifikasi.
                                </p>

                                <TextAreaField
                                    name="summary"
                                    label="Ringkasan"
                                    rows={2}
                                    defaultValue={course?.summary}
                                    error={errors.summary}
                                />
                                <RichTextField
                                    name="description"
                                    label="Deskripsi"
                                    defaultValue={course?.description}
                                    error={errors.description}
                                />
                            </section>

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className="text-sm font-semibold">Akses</h2>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <SelectField
                                        name="access_type"
                                        label="Tipe akses"
                                        defaultValue={
                                            course?.access_type ??
                                            'enrolled_only'
                                        }
                                        options={accessTypes}
                                        error={errors.access_type}
                                    />
                                    <TextField
                                        name="price"
                                        label="Harga (hanya untuk kelas yang dapat dibeli)"
                                        type="number"
                                        min={0}
                                        defaultValue={course?.price}
                                        error={errors.price}
                                    />
                                    <TextField
                                        name="access_duration_days"
                                        label="Masa akses (hari)"
                                        type="number"
                                        min={1}
                                        defaultValue={
                                            course?.access_duration_days
                                        }
                                        error={errors.access_duration_days}
                                    />
                                    <TextField
                                        name="estimated_minutes"
                                        label="Perkiraan durasi (menit)"
                                        type="number"
                                        min={1}
                                        defaultValue={course?.estimated_minutes}
                                        error={errors.estimated_minutes}
                                    />
                                    <TextField
                                        name="passing_score"
                                        label="Nilai kelulusan"
                                        type="number"
                                        min={0}
                                        max={100}
                                        defaultValue={course?.passing_score}
                                        error={errors.passing_score}
                                    />
                                </div>

                                <p className="text-xs text-muted-foreground">
                                    Masa akses dikosongkan berarti selamanya.
                                    Harga hanya disimpan untuk kelas bertipe
                                    dapat dibeli — pada tipe lain nilainya
                                    dikosongkan sendiri saat disimpan.
                                </p>
                            </section>

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className="text-sm font-semibold">
                                    Sampul & Publikasi
                                </h2>

                                {course?.thumbnail_path && (
                                    <MediaImage
                                        path={course.thumbnail_path}
                                        alt={course.title}
                                        width={320}
                                        height={180}
                                        className="rounded-lg border"
                                    />
                                )}

                                <div className="grid gap-1.5">
                                    <Label htmlFor="thumbnail">
                                        Gambar sampul
                                    </Label>
                                    <Input
                                        id="thumbnail"
                                        name="thumbnail"
                                        type="file"
                                        accept="image/*"
                                    />
                                    <ImageHint
                                        lebar={1200}
                                        tinggi={675}
                                        maksMb={2}
                                    />
                                    <InputError message={errors.thumbnail} />
                                </div>

                                <div className="flex flex-wrap gap-6">
                                    <CheckboxField
                                        name="requires_sequential"
                                        label="Pelajaran harus diselesaikan berurutan"
                                        defaultChecked={
                                            course?.requires_sequential
                                        }
                                    />
                                    <CheckboxField
                                        name="is_published"
                                        label="Terbitkan"
                                        defaultChecked={course?.is_published}
                                    />
                                </div>
                            </section>

                            <div className="flex gap-3">
                                <Button type="submit" disabled={processing}>
                                    {editing
                                        ? 'Simpan Perubahan'
                                        : 'Buat Kelas'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CourseForm.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Kelas Online', href: '/admin/kelas' },
        ]}
    >
        {page}
    </AppLayout>
);
