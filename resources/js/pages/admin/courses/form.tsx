import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { ImageHint } from '@/components/admin/image-hint';
import { RichTextField } from '@/components/admin/rich-text-field';
import { Flash } from '@/components/admin/flash';
import {
    CheckboxField,
    SelectField,
    TextAreaField,
    TextField,
} from '@/components/admin/resource-field';
import AlertError from '@/components/alert-error';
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

/**
 * Kolom yang benar-benar dirender formulir ini, per peran.
 *
 * Tipe akses, harga, dan penerbitan disembunyikan dari mentor — tiganya
 * keputusan lembaga. Lihat CourseController::withUpload().
 */
function kolomTerlihat(mentorSaja: boolean): Set<string> {
    const kolom = [
        'title',
        'slug',
        'summary',
        'description',
        'training_scheme_id',
        'level',
        'estimated_minutes',
        'access_duration_days',
        'requires_sequential',
        'thumbnail',
    ];

    return new Set(
        mentorSaja
            ? kolom
            : [...kolom, 'access_type', 'price', 'is_published'],
    );
}

/**
 * Jaring pengaman untuk galat yang tidak punya kolom di layar ini.
 *
 * `InputError` menempel pada kolomnya masing-masing, sehingga galat
 * untuk kolom yang tidak dirender tidak muncul di mana pun: tombol
 * simpan sekadar diam, dan tidak ada satu pun petunjuk mengapa. Persis
 * itu yang dialami mentor sampai 3 Desember 2026 — `access_type` wajib
 * diisi, kolomnya disembunyikan darinya, dan galatnya tak terlihat.
 *
 * Aturan validasinya sudah diperbaiki; ini yang memastikan kelas bug
 * yang sama tidak bisa diam-diam lagi.
 */
function GalatTanpaKolom({
    errors,
    mentorSaja,
}: {
    errors: Record<string, string>;
    mentorSaja: boolean;
}) {
    const terlihat = kolomTerlihat(mentorSaja);
    const pesan = Object.entries(errors)
        .filter(([kolom]) => !terlihat.has(kolom))
        .map(([, teks]) => teks);

    if (pesan.length === 0) {
        return null;
    }

    return <AlertError errors={pesan} title="Kelas belum bisa disimpan" />;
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

/**
 * Apa arti tiap tipe akses, dalam kalimat yang menyebut akibatnya.
 *
 * Nama pilihannya sendiri tidak cukup. "Gratis" terbaca sebagai gratis
 * bagi peserta, padahal artinya terbuka bagi SIAPA PUN yang punya akun
 * — termasuk orang yang baru mendaftar lima detik lalu dan belum
 * pernah mengikuti pelatihan apa pun.
 */
const ARTI_AKSES: Record<string, string> = {
    enrolled_only:
        'Terbuka otomatis bagi peserta yang pendaftarannya diverifikasi pada ' +
        'batch mana pun dengan skema yang sama. Bukan batch tertentu — semua ' +
        'batch berskema itu, sekarang dan seterusnya. Tanpa skema di atas, ' +
        'tidak ada peserta yang pernah mendapatkannya.',
    purchasable:
        'Dijual terpisah. Siapa pun dapat membelinya tanpa mendaftar pelatihan, ' +
        'dan aksesnya terbuka begitu pembayarannya lunas.',
    free:
        'Terbuka bagi SIAPA PUN yang punya akun — cukup masuk, tanpa perlu ' +
        'mendaftar pelatihan dan tanpa membayar.',
};

export default function CourseForm({
    course,
    schemes,
    levels,
    accessTypes,
}: Props) {
    const [tipeAkses, setTipeAkses] = useState(
        course?.access_type ?? 'enrolled_only',
    );

    /*
     * Mentor tidak melihat kolom penerbitan, harga, dan tipe akses.
     * Ketiganya keputusan lembaga, bukan pengajaran — dan ditegakkan
     * juga di sisi server, karena kolom yang sekadar disembunyikan
     * tetap dapat dikirim siapa pun yang menyusun permintaannya
     * sendiri.
     */
    const peran = usePage<{ auth: { user?: { role?: string } } }>().props.auth
        ?.user?.role;
    const mentorSaja = peran === 'mentor';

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
                            <GalatTanpaKolom
                                errors={errors}
                                mentorSaja={mentorSaja}
                            />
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

                                {/*
                                    Satu kolom pilihan, tiga akibat besar, dan
                                    tidak satu pun terbaca dari namanya. Yang
                                    paling mudah luput adalah akibat ketiga:
                                    memasang skema di sini menambah syarat
                                    kelulusan bagi SELURUH peserta skema itu.
                                */}
                                <div className="rounded-xl border border-ds-amber bg-ds-amber/40 px-4 py-3 text-[13px] text-ds-ink-soft">
                                    <p className="font-semibold text-ds-ink">
                                        Skema pelatihan menentukan tiga hal
                                        sekaligus:
                                    </p>
                                    <ol className="mt-1.5 list-decimal space-y-1 pl-4">
                                        <li>
                                            <strong>
                                                Siapa yang dapat akses otomatis
                                            </strong>{' '}
                                            — peserta terverifikasi di batch
                                            mana pun berskema sama, bukan batch
                                            tertentu.
                                        </li>
                                        <li>
                                            <strong>Siapa pengajarnya</strong> —
                                            pengajar yang ditugaskan ke batch
                                            skema ini yang boleh menyusun kuis
                                            dan menilai esainya.
                                        </li>
                                        <li>
                                            <strong>
                                                Syarat terbit sertifikat
                                            </strong>{' '}
                                            — begitu skema punya kelas online,
                                            seluruh peserta skema itu wajib
                                            menyelesaikannya sebelum
                                            sertifikatnya boleh terbit.
                                        </li>
                                    </ol>
                                    <p className="mt-2">
                                        Dikosongkan berarti kelas berdiri
                                        sendiri: tidak ada peserta batch yang
                                        mendapatkannya otomatis, dan{' '}
                                        <strong>
                                            tidak ada pengajar yang dapat
                                            mengelolanya
                                        </strong>
                                        .
                                    </p>
                                </div>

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
                                    {!mentorSaja && (
                                        <SelectField
                                            name="access_type"
                                            label="Tipe akses"
                                            defaultValue={
                                                course?.access_type ??
                                                'enrolled_only'
                                            }
                                            options={accessTypes}
                                            onChange={setTipeAkses}
                                            error={errors.access_type}
                                            className="sm:col-span-2"
                                        />
                                    )}

                                    <p className="text-[13px] text-ds-ink-soft sm:col-span-2">
                                        {mentorSaja
                                            ? 'Tipe akses, harga, dan penerbitan ditentukan Owner atau Staf. Kelas yang Anda buat tersimpan sebagai draf.'
                                            : ARTI_AKSES[tipeAkses]}
                                    </p>

                                    {!mentorSaja &&
                                        tipeAkses === 'purchasable' && (
                                            <TextField
                                                name="price"
                                                label="Harga"
                                                type="number"
                                                min={0}
                                                defaultValue={course?.price}
                                                error={errors.price}
                                                required
                                            />
                                        )}
                                    <TextField
                                        name="access_duration_days"
                                        label="Masa akses (hari)"
                                        type="number"
                                        min={1}
                                        defaultValue={
                                            course?.access_duration_days
                                        }
                                        error={errors.access_duration_days}
                                        hint="Dihitung sejak aksesnya dibuka. Kosongkan untuk akses tanpa batas waktu."
                                    />
                                    <TextField
                                        name="estimated_minutes"
                                        label="Perkiraan durasi (menit)"
                                        type="number"
                                        min={1}
                                        defaultValue={course?.estimated_minutes}
                                        error={errors.estimated_minutes}
                                    />
                                </div>

                                {!mentorSaja && (
                                    <p className="text-xs text-muted-foreground">
                                        Harga hanya disimpan untuk kelas bertipe
                                        dapat dibeli — pada tipe lain nilainya
                                        dikosongkan sendiri saat disimpan.
                                    </p>
                                )}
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
                                    {!mentorSaja && (
                                        <CheckboxField
                                            name="is_published"
                                            label="Terbitkan"
                                            defaultChecked={
                                                course?.is_published
                                            }
                                        />
                                    )}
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
