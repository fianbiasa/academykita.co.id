import { Form, Head, Link } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { ImageHint } from '@/components/admin/image-hint';
import { RichTextField } from '@/components/admin/rich-text-field';
import { Flash } from '@/components/admin/flash';
import {
    SelectField,
    TextAreaField,
    TextField,
} from '@/components/admin/resource-field';
import InputError from '@/components/input-error';
import { MediaImage } from '@/components/public/media-image';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { index, registrants, store, update } from '@/routes/admin/events';
import { layout, surface, text } from '@/lib/theme';
import { Input } from '@/components/ui/input';

interface Option {
    value: string;
    label: string;
}

interface Speaker {
    name: string;
    title?: string | null;
    bio?: string | null;
}

/**
 * Id baris yang bertahan selama komponen hidup, dipakai sebagai `key`.
 * Indeks tidak bisa dipakai: indeks berubah begitu satu baris dihapus,
 * dan React mencocokkan baris yang salah.
 */
interface SpeakerRow extends Speaker {
    rowId: number;
}

let rowCounter = 0;

function nextRowId(): number {
    rowCounter += 1;

    return rowCounter;
}

interface EventData {
    id: number;
    title: string;
    slug: string;
    type: string;
    description: string | null;
    delivery_mode: string;
    location_name: string | null;
    address: string | null;
    maps_url: string | null;
    online_url: string | null;
    starts_at: string;
    ends_at: string;
    registration_closes_at: string | null;
    quota: number | null;
    price: string;
    speakers: Speaker[];
    status: string;
    meta_title: string | null;
    meta_description: string | null;
    cover_path: string | null;
}

interface Props {
    event: EventData | null;
    types: Option[];
    deliveryModes: Option[];
    statuses: Option[];
}

export default function EventForm({
    event,
    types,
    deliveryModes,
    statuses,
}: Props) {
    const editing = event !== null;

    /*
     * Daftar pembicara dikendalikan sepenuhnya dari state, dan tiap baris
     * diberi id sendiri.
     *
     * Semula barisnya memakai `key={index}` dengan input tak terkontrol
     * (`defaultValue`). `defaultValue` hanya berlaku saat elemen pertama
     * dipasang, sehingga menghapus baris tengah tidak melepas satu pun
     * node DOM — React cukup memangkas baris terakhir dan menata ulang
     * sisanya, lalu nilai barunya diabaikan peramban. Menghapus Budi dari
     * [Andi, Budi, Citra] menyisakan [Andi, Budi] di layar dan tersimpan:
     * yang diminta hilang bertahan, yang terakhir lenyap.
     *
     * Pembaruannya fungsional agar dua perubahan dalam satu tick tidak
     * saling menimpa.
     */
    const [speakers, setSpeakers] = useState<SpeakerRow[]>(() =>
        (event?.speakers ?? []).map((speaker) => ({
            ...speaker,
            rowId: nextRowId(),
        })),
    );

    const addSpeaker = () =>
        setSpeakers((previous) => [
            ...previous,
            { rowId: nextRowId(), name: '', title: '', bio: '' },
        ]);

    const removeSpeaker = (rowId: number) =>
        setSpeakers((previous) =>
            previous.filter((row) => row.rowId !== rowId),
        );

    const editSpeaker = (rowId: number, field: keyof Speaker, value: string) =>
        setSpeakers((previous) =>
            previous.map((row) =>
                row.rowId === rowId ? { ...row, [field]: value } : row,
            ),
        );

    return (
        <>
            <Head title={editing ? `Ubah ${event.title}` : 'Acara Baru'} />

            <div className={`${layout.page}`}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className={`${text.pageTitle}`}>
                        {editing ? 'Ubah Acara' : 'Acara Baru'}
                    </h1>
                    <div className="flex items-center gap-4">
                        {editing && (
                            <Link
                                href={registrants(event.id)}
                                className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-blue-600 transition-colors hover:bg-ds-blue-50"
                            >
                                Daftar pendaftar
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
                    {...(editing ? update.form(event.id) : store.form())}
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
                                        label="Judul acara"
                                        defaultValue={event?.title}
                                        error={errors.title}
                                        required
                                    />
                                    <TextField
                                        name="slug"
                                        label="Slug"
                                        defaultValue={event?.slug}
                                        error={errors.slug}
                                        required
                                    />
                                    <SelectField
                                        name="type"
                                        label="Jenis acara"
                                        defaultValue={event?.type ?? 'seminar'}
                                        options={types}
                                        error={errors.type}
                                    />
                                    <SelectField
                                        name="status"
                                        label="Status"
                                        defaultValue={event?.status ?? 'draft'}
                                        options={statuses}
                                        error={errors.status}
                                    />
                                </div>

                                <RichTextField
                                    name="description"
                                    label="Deskripsi & rundown"
                                    defaultValue={event?.description}
                                    error={errors.description}
                                />
                            </section>

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className="text-sm font-semibold">
                                    Waktu & tempat
                                </h2>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <TextField
                                        name="starts_at"
                                        label="Mulai"
                                        type="datetime-local"
                                        defaultValue={event?.starts_at}
                                        error={errors.starts_at}
                                        required
                                    />
                                    <TextField
                                        name="ends_at"
                                        label="Selesai"
                                        type="datetime-local"
                                        defaultValue={event?.ends_at}
                                        error={errors.ends_at}
                                        required
                                    />
                                    <TextField
                                        name="registration_closes_at"
                                        label="Pendaftaran ditutup"
                                        type="datetime-local"
                                        defaultValue={
                                            event?.registration_closes_at
                                        }
                                        error={errors.registration_closes_at}
                                    />
                                    <SelectField
                                        name="delivery_mode"
                                        label="Metode pelaksanaan"
                                        defaultValue={
                                            event?.delivery_mode ?? 'offline'
                                        }
                                        options={deliveryModes}
                                        error={errors.delivery_mode}
                                    />
                                    <TextField
                                        name="location_name"
                                        label="Nama lokasi"
                                        defaultValue={event?.location_name}
                                        error={errors.location_name}
                                    />
                                    <TextField
                                        name="maps_url"
                                        label="Tautan peta"
                                        defaultValue={event?.maps_url}
                                        error={errors.maps_url}
                                    />
                                </div>

                                <TextAreaField
                                    name="address"
                                    label="Alamat"
                                    rows={2}
                                    defaultValue={event?.address}
                                    error={errors.address}
                                />

                                <TextField
                                    name="online_url"
                                    label="Tautan ruang daring"
                                    defaultValue={event?.online_url}
                                    error={errors.online_url}
                                />
                                <p className="text-xs text-muted-foreground">
                                    Tautan ini tidak pernah ditampilkan di
                                    halaman publik — hanya pada e-tiket
                                    pendaftar.
                                </p>
                            </section>

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className="text-sm font-semibold">
                                    Kuota & harga
                                </h2>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <TextField
                                        name="quota"
                                        label="Kuota"
                                        type="number"
                                        min={1}
                                        defaultValue={event?.quota}
                                        error={errors.quota}
                                    />
                                    <TextField
                                        name="price"
                                        label="Harga tiket (Rp)"
                                        type="number"
                                        min={0}
                                        defaultValue={event?.price ?? '0'}
                                        error={errors.price}
                                        required
                                    />
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    Kuota dikosongkan berarti tanpa batas kursi.
                                    Harga 0 berarti acara gratis — e-tiketnya
                                    terbit seketika, tanpa tagihan.
                                </p>
                            </section>

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <div className="flex items-center justify-between">
                                    <h2 className="text-sm font-semibold">
                                        Pembicara
                                    </h2>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        onClick={addSpeaker}
                                    >
                                        <Plus
                                            className="size-3.5"
                                            aria-hidden
                                        />
                                        Tambah
                                    </Button>
                                </div>

                                {speakers.length === 0 ? (
                                    <p className={`${text.muted}`}>
                                        Belum ada pembicara terdaftar.
                                    </p>
                                ) : (
                                    speakers.map((speaker, index) => (
                                        <div
                                            key={speaker.rowId}
                                            className="grid gap-3 rounded-lg border p-4 sm:grid-cols-2"
                                        >
                                            <TextField
                                                name={`speakers[${index}][name]`}
                                                label="Nama"
                                                value={speaker.name}
                                                onChange={(value) =>
                                                    editSpeaker(
                                                        speaker.rowId,
                                                        'name',
                                                        value,
                                                    )
                                                }
                                                error={
                                                    errors[
                                                        `speakers.${index}.name`
                                                    ]
                                                }
                                                required
                                            />
                                            <TextField
                                                name={`speakers[${index}][title]`}
                                                label="Jabatan"
                                                value={speaker.title ?? ''}
                                                onChange={(value) =>
                                                    editSpeaker(
                                                        speaker.rowId,
                                                        'title',
                                                        value,
                                                    )
                                                }
                                                error={
                                                    errors[
                                                        `speakers.${index}.title`
                                                    ]
                                                }
                                            />
                                            <TextAreaField
                                                name={`speakers[${index}][bio]`}
                                                label="Profil singkat"
                                                rows={2}
                                                value={speaker.bio ?? ''}
                                                onChange={(value) =>
                                                    editSpeaker(
                                                        speaker.rowId,
                                                        'bio',
                                                        value,
                                                    )
                                                }
                                                error={
                                                    errors[
                                                        `speakers.${index}.bio`
                                                    ]
                                                }
                                                className="sm:col-span-2"
                                            />
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                className="justify-self-start text-rose-600"
                                                onClick={() =>
                                                    removeSpeaker(speaker.rowId)
                                                }
                                            >
                                                <Trash2
                                                    className="size-3.5"
                                                    aria-hidden
                                                />
                                                Hapus pembicara
                                            </Button>
                                        </div>
                                    ))
                                )}
                            </section>

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className="text-sm font-semibold">
                                    Sampul & SEO
                                </h2>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="cover">Gambar sampul</Label>
                                    <Input
                                        id="cover"
                                        name="cover"
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                    />
                                    <ImageHint
                                        lebar={1200}
                                        tinggi={675}
                                        maksMb={3}
                                        catatan="Gambar ini juga dipakai sebagai pratinjau saat tautan acaranya dibagikan di WhatsApp dan media sosial."
                                    />
                                    <InputError message={errors.cover} />
                                </div>

                                {event?.cover_path && (
                                    <MediaImage
                                        path={event.cover_path}
                                        alt={event.title}
                                        width={320}
                                        height={180}
                                        className="rounded-lg border object-cover"
                                    />
                                )}

                                <TextField
                                    name="meta_title"
                                    label="Meta title"
                                    defaultValue={event?.meta_title}
                                    error={errors.meta_title}
                                />
                                <TextAreaField
                                    name="meta_description"
                                    label="Meta description"
                                    rows={2}
                                    defaultValue={event?.meta_description}
                                    error={errors.meta_description}
                                />
                            </section>

                            <Button type="submit" disabled={processing}>
                                {editing ? 'Simpan Perubahan' : 'Buat Acara'}
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

EventForm.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
