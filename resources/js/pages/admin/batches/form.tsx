import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { Flash } from '@/components/admin/flash';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { index, store, update } from '@/routes/admin/batches';
import { index as sessionsIndex } from '@/routes/admin/sessions';
import { layout, surface, text } from '@/lib/theme';
import { Input } from '@/components/ui/input';

interface Option {
    value: string;
    label: string;
}

interface Batch {
    id: number;
    training_scheme_id: number;
    company_id: number | null;
    code: string;
    title: string | null;
    delivery_mode: string;
    location_name: string | null;
    address: string | null;
    maps_url: string | null;
    online_meeting_url: string | null;
    whatsapp_group_url: string | null;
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

interface MentorOption {
    id: number;
    name: string;
    headline: string | null;
    isAssessor: boolean;
}

interface Penugasan {
    user_id: number;
    role: string;
    fee: number | null;
}

interface Props {
    batch: Batch | null;
    schemes: {
        id: number;
        name: string;
        code: string;
        base_price: string | null;
    }[];
    deliveryModes: Option[];
    statuses: Option[];
    companies: { id: number; name: string }[];
    mentorOptions: MentorOption[];
    mentorRoles: Option[];
    mentors: Penugasan[];
}

/** Gaya <select> asli agar tingginya sama persis dengan <Input>. */
const SELECT =
    'h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

/**
 * Keterangan yang mengisi separuh baris yang jika tidak akan menganga.
 *
 * Bukan tambalan: keduanya menjelaskan tanggal yang perilakunya tidak
 * terbaca dari namanya — kapan pendaftaran benar-benar tertutup, dan
 * sampai kapan harga early bird dipakai.
 */
function Catatan({ children }: { children: React.ReactNode }) {
    return (
        <p className={`self-end pb-2 ${text.muted} sm:pb-2.5`}>{children}</p>
    );
}

/**
 * Penugasan pengajar pada sebuah batch.
 *
 * Tanpa baris di sini, mentor membuka area kerjanya dan menemukan daftar
 * batch yang kosong: ia tidak dapat merekam presensi, tidak dapat
 * menilai asesmen, dan tidak ada satu pun pesan yang menjelaskan
 * sebabnya. Seluruh halaman mentor menyaring berdasarkan tabel ini.
 */
function Pengajar({
    pilihan,
    peran,
    terpasang,
}: {
    pilihan: MentorOption[];
    peran: Option[];
    terpasang: Penugasan[];
}) {
    const [baris, setBaris] = useState<number[]>(
        Array.from({ length: Math.max(terpasang.length, 1) }, (_, i) => i),
    );

    if (pilihan.length === 0) {
        return (
            <p className={text.muted}>
                Belum ada akun berperan Mentor yang aktif. Buat lewat{' '}
                <Link
                    href="/admin/pengguna"
                    className="font-medium text-ds-blue-600"
                >
                    Manajemen Akun
                </Link>
                , lalu isi profilnya di{' '}
                <Link
                    href="/admin/pengajar"
                    className="font-medium text-ds-blue-600"
                >
                    Pengajar
                </Link>
                .
            </p>
        );
    }

    return (
        <div className="grid gap-3">
            {baris.map((kunci, i) => (
                <div
                    key={kunci}
                    className="grid gap-2 sm:grid-cols-[1fr_auto_auto_auto] sm:items-center"
                >
                    <select
                        name={`mentors[${i}][user_id]`}
                        defaultValue={terpasang[i]?.user_id ?? ''}
                        className={SELECT}
                        aria-label={`Pengajar ${i + 1}`}
                    >
                        <option value="">Pilih pengajar</option>
                        {pilihan.map((mentor) => (
                            <option key={mentor.id} value={mentor.id}>
                                {mentor.name}
                                {mentor.isAssessor ? ' — asesor' : ''}
                            </option>
                        ))}
                    </select>

                    <select
                        name={`mentors[${i}][role]`}
                        defaultValue={terpasang[i]?.role ?? 'lead'}
                        className={`${SELECT} sm:w-44`}
                        aria-label={`Peran pengajar ${i + 1}`}
                    >
                        {peran.map((p) => (
                            <option key={p.value} value={p.value}>
                                {p.label}
                            </option>
                        ))}
                    </select>

                    <div className="relative sm:w-44">
                        <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-ds-ink-faint">
                            Rp
                        </span>
                        <Input
                            name={`mentors[${i}][fee]`}
                            type="number"
                            inputMode="numeric"
                            min={0}
                            step={50000}
                            defaultValue={terpasang[i]?.fee ?? ''}
                            placeholder="Honorarium"
                            aria-label={`Honorarium pengajar ${i + 1}`}
                            className="pl-9"
                        />
                    </div>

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
                        aria-label={`Hapus pengajar ${i + 1}`}
                    >
                        ×
                    </Button>
                </div>
            ))}

            <div>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() =>
                        setBaris((kini) => [...kini, Math.max(...kini, -1) + 1])
                    }
                >
                    Tambah pengajar
                </Button>
            </div>
        </div>
    );
}

export default function BatchForm({
    batch,
    schemes,
    deliveryModes,
    statuses,
    companies,
    mentorOptions,
    mentorRoles,
    mentors,
}: Props) {
    const editing = batch !== null;

    /*
     * Harga acuan skema mengisi kolom harga batch baru.
     *
     * `base_price` sudah lama dikirim ke formulir ini tetapi tidak
     * pernah dipakai — angka yang diketik di halaman skema tidak
     * berakibat apa pun di mana pun. Sejak katalog menampilkan harga
     * batch, satu-satunya gunanya memang tinggal ini: titik awal yang
     * mengurangi salah ketik, dan tetap dapat diubah.
     *
     * Hanya untuk batch baru, dan hanya mengisi kolom yang masih
     * kosong — menimpa harga yang sudah diketik staf adalah hal
     * terakhir yang boleh dilakukan sebuah kolom pilihan.
     */
    const [harga, setHarga] = useState<string>(
        batch?.price === null || batch?.price === undefined
            ? ''
            : String(batch.price),
    );

    const pilihSkema = (id: string) => {
        if (editing || harga !== '') {
            return;
        }

        const acuan = schemes.find((s) => String(s.id) === id)?.base_price;

        if (acuan !== null && acuan !== undefined && acuan !== '') {
            setHarga(String(Math.round(Number.parseFloat(acuan))));
        }
    };

    return (
        <>
            <Head title={editing ? `Ubah ${batch.code}` : 'Tambah Batch'} />

            <div className={`${layout.page} ${layout.formPage}`}>
                <Flash />

                <h1 className={`${text.pageTitle}`}>
                    {editing ? 'Ubah Batch' : 'Tambah Batch'}
                </h1>

                <Form
                    {...(editing ? update.form(batch.id) : store.form())}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className={text.sectionTitle}>
                                    Program &amp; Identitas
                                </h2>

                                <div className={layout.formGrid}>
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
                                            onChange={(event) =>
                                                pilihSkema(event.target.value)
                                            }
                                            required
                                            className={SELECT}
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

                                    <div className="grid gap-1.5 sm:col-span-2">
                                        <Label htmlFor="title">
                                            Judul batch{' '}
                                            <span className="font-normal text-muted-foreground">
                                                (opsional)
                                            </span>
                                        </Label>
                                        <Input
                                            id="title"
                                            name="title"
                                            defaultValue={batch?.title ?? ''}
                                            placeholder="Kosongkan untuk memakai nama skemanya"
                                        />
                                        <InputError message={errors.title} />
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="status">Status</Label>
                                        <select
                                            id="status"
                                            name="status"
                                            defaultValue={
                                                batch?.status ?? 'draft'
                                            }
                                            className={SELECT}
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
                                            className={SELECT}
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
                                <h2 className={text.sectionTitle}>
                                    Waktu &amp; Lokasi
                                </h2>

                                <div className={layout.formGrid}>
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

                                    <Catatan>
                                        Pendaftaran tertutup setelah tanggal ini
                                        berakhir. Kosongkan bila dibiarkan
                                        terbuka sampai batch dimulai.
                                    </Catatan>

                                    <div className="grid gap-1.5 sm:col-span-2">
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

                                    <div className="grid gap-1.5 sm:col-span-2">
                                        <Label htmlFor="address">Alamat</Label>
                                        <textarea
                                            id="address"
                                            name="address"
                                            rows={2}
                                            defaultValue={batch?.address ?? ''}
                                            className="min-h-[72px] rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                        />
                                        <InputError message={errors.address} />
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="maps_url">
                                            Tautan Google Maps
                                        </Label>
                                        <Input
                                            id="maps_url"
                                            name="maps_url"
                                            type="url"
                                            defaultValue={batch?.maps_url ?? ''}
                                            placeholder="https://maps.app.goo.gl/…"
                                        />
                                        <InputError message={errors.maps_url} />
                                    </div>

                                    {/*
                                        Tautan meeting tingkat batch,
                                        dipakai bila seluruh pertemuan
                                        memakai tautan yang sama. Tiap
                                        sesi boleh menimpanya lewat
                                        halaman Atur Sesi.
                                    */}
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="online_meeting_url">
                                            Tautan meeting
                                        </Label>
                                        <Input
                                            id="online_meeting_url"
                                            name="online_meeting_url"
                                            type="url"
                                            defaultValue={
                                                batch?.online_meeting_url ?? ''
                                            }
                                            placeholder="https://meet.google.com/…"
                                        />
                                        <p className="text-xs text-muted-foreground">
                                            Untuk metode Daring dan Hibrida.
                                            Dapat ditimpa per sesi.
                                        </p>
                                        <InputError
                                            message={errors.online_meeting_url}
                                        />
                                    </div>

                                    {/*
                                        Tautan undangan grup WhatsApp
                                        angkatan ini. Dikirim otomatis
                                        kepada peserta begitu
                                        pembayarannya lunas, jadi isi
                                        hanya bila grupnya memang sudah
                                        dibuat.
                                    */}
                                    <div className="grid gap-1.5 sm:col-span-2">
                                        <Label htmlFor="whatsapp_group_url">
                                            Tautan grup WhatsApp
                                        </Label>
                                        <Input
                                            id="whatsapp_group_url"
                                            name="whatsapp_group_url"
                                            type="url"
                                            defaultValue={
                                                batch?.whatsapp_group_url ?? ''
                                            }
                                            placeholder="https://chat.whatsapp.com/…"
                                        />
                                        <p className="text-xs text-muted-foreground">
                                            Dikirim otomatis lewat WhatsApp
                                            kepada peserta yang pembayarannya
                                            sudah lunas, dan tampil di halaman
                                            pendaftarannya. Kosongkan bila
                                            grupnya belum dibuat.
                                        </p>
                                        <InputError
                                            message={errors.whatsapp_group_url}
                                        />
                                    </div>
                                </div>
                            </section>

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className={text.sectionTitle}>
                                    Kepemilikan
                                </h2>

                                <div className="grid gap-1.5 sm:max-w-md">
                                    <Label htmlFor="company_id">
                                        Perusahaan pemilik
                                    </Label>
                                    <select
                                        id="company_id"
                                        name="company_id"
                                        defaultValue={batch?.company_id ?? ''}
                                        className={SELECT}
                                    >
                                        <option value="">
                                            Batch publik — terbuka untuk umum
                                        </option>
                                        {companies.map((perusahaan) => (
                                            <option
                                                key={perusahaan.id}
                                                value={perusahaan.id}
                                            >
                                                {perusahaan.name}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.company_id} />
                                </div>

                                {/*
                                    Akibatnya besar dan tidak terbaca dari
                                    nama kolomnya: batch privat lenyap dari
                                    seluruh permukaan publik. Staf yang
                                    memilihnya tanpa tahu ini akan mengira
                                    jadwalnya hilang.
                                */}
                                <div className="rounded-xl border border-ds-amber bg-ds-amber/40 px-4 py-3 text-[13px] text-ds-ink-soft">
                                    Batch milik perusahaan{' '}
                                    <strong className="font-semibold text-ds-ink">
                                        tidak tampil di /jadwal
                                    </strong>
                                    , tidak muncul di katalog, dan harganya
                                    tidak pernah menjadi &ldquo;mulai
                                    dari&rdquo; di halaman skema. Peserta
                                    didaftarkan oleh staf, bukan mendaftar
                                    sendiri.
                                    {companies.length === 0 && (
                                        <>
                                            {' '}
                                            Belum ada perusahaan terdaftar —
                                            tambahkan lewat menu Perusahaan.
                                        </>
                                    )}
                                </div>
                            </section>

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className={text.sectionTitle}>Pengajar</h2>
                                <p className={text.muted}>
                                    Hanya pengajar yang ditugaskan di sini dapat
                                    membuka batch ini, merekam presensi, dan
                                    menilai asesmen pesertanya.
                                </p>

                                <Pengajar
                                    pilihan={mentorOptions}
                                    peran={mentorRoles}
                                    terpasang={mentors}
                                />
                            </section>

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className={text.sectionTitle}>
                                    Kuota &amp; Harga
                                </h2>

                                <div className={layout.formGrid}>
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

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="price">Harga</Label>
                                        <Rupiah
                                            id="price"
                                            name="price"
                                            value={harga}
                                            onChange={setHarga}
                                            required
                                        />
                                        <InputError message={errors.price} />
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="early_bird_price">
                                            Harga early bird
                                        </Label>
                                        <Rupiah
                                            id="early_bird_price"
                                            name="early_bird_price"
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

                                    <Catatan>
                                        Harga early bird dipakai selama tanggal
                                        pendaftaran belum melewati tanggal ini.
                                    </Catatan>
                                </div>
                            </section>

                            <section
                                className={`space-y-3 ${surface.card} p-5`}
                            >
                                <h2 className={text.sectionTitle}>
                                    Catatan Internal
                                </h2>
                                <p className={text.muted}>
                                    Hanya terlihat Owner dan Staf. Tidak pernah
                                    tampil di situs publik maupun di halaman
                                    peserta.
                                </p>
                                <textarea
                                    id="notes"
                                    name="notes"
                                    rows={3}
                                    defaultValue={batch?.notes ?? ''}
                                    className="min-h-[88px] w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                />
                                <InputError message={errors.notes} />
                            </section>

                            <div className="flex flex-wrap gap-3">
                                <Button type="submit" disabled={processing}>
                                    {editing
                                        ? 'Simpan Perubahan'
                                        : 'Buat Batch'}
                                </Button>
                                {editing && (
                                    <Button variant="outline" asChild>
                                        <Link href={sessionsIndex(batch.id)}>
                                            Atur Sesi
                                        </Link>
                                    </Button>
                                )}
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

/**
 * Kolom nominal rupiah.
 *
 * Awalan "Rp" dicetak di dalam kolom, bukan di label. Tanpanya angka
 * 5899465 terbaca sebagai sesuatu yang tak bersatuan, dan staf yang
 * terbiasa menyalin harga bertitik dari dokumen lain tidak punya
 * petunjuk bahwa yang diminta di sini adalah angka polos.
 */
function Rupiah({
    id,
    name,
    defaultValue,
    value,
    onChange,
    required,
}: {
    id: string;
    name: string;
    defaultValue?: string | number;
    value?: string;
    onChange?: (nilai: string) => void;
    required?: boolean;
}) {
    return (
        <div className="relative">
            <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-ds-ink-faint">
                Rp
            </span>
            <Input
                id={id}
                name={name}
                type="number"
                inputMode="numeric"
                min={0}
                step={1000}
                {...(onChange === undefined
                    ? { defaultValue }
                    : {
                          value: value ?? '',
                          onChange: (
                              event: React.ChangeEvent<HTMLInputElement>,
                          ) => onChange(event.target.value),
                      })}
                required={required}
                className="pl-9"
            />
        </div>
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
