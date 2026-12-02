import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { useGulirKeFormulir } from '@/components/admin/panel-formulir';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { destroy, generate, store, update } from '@/routes/admin/sessions';
import {
    edit as batchEdit,
    index as batchesIndex,
} from '@/routes/admin/batches';
import { layout, surface, text } from '@/lib/theme';
import { hapus } from '@/lib/kirim';

interface Option {
    value: string;
    label: string;
}

interface Sesi {
    id: number;
    title: string;
    session_date: string;
    start_time: string;
    end_time: string;
    type: string;
    typeLabel: string;
    mentor_id: number | null;
    mentorName: string | null;
    room: string | null;
    online_meeting_url: string | null;
    description: string | null;
    attendanceCount: number;
}

interface Props {
    batch: {
        id: number;
        code: string;
        schemeName: string | null;
        startDate: string;
        endDate: string;
        dayCount: number;
    };
    sessions: Sesi[];
    types: Option[];
    mentorOptions: { id: number; name: string }[];
    defaults: { start_time: string; end_time: string };
}

const SELECT =
    'h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

/**
 * Panelnya sudah berada di atas tabel, tetapi tombol "Ubah" ada di
 * setiap baris sesi — menekannya pada baris terbawah meninggalkan
 * formulirnya di luar layar. Pembungkusnya memakai kait yang sama
 * dengan PanelFormulir, bukan komponennya, karena formulir ini sudah
 * punya kartu dan judulnya sendiri.
 */
function FormSesi({
    batch,
    sesi,
    types,
    mentorOptions,
    defaults,
    onClose,
}: {
    batch: Props['batch'];
    sesi: Sesi | null;
    types: Option[];
    mentorOptions: { id: number; name: string }[];
    defaults: Props['defaults'];
    onClose: () => void;
}) {
    const pembungkus = useGulirKeFormulir<HTMLDivElement>(sesi?.id ?? 'baru');

    return (
        <div ref={pembungkus}>
            <Form
                {...(sesi === null
                    ? store.form(batch.id)
                    : update.form(sesi.id))}
                onSuccess={onClose}
                className={`${surface.inset} space-y-4 p-4`}
            >
                {({ processing, errors }) => (
                    <>
                        <h2 className={text.sectionTitle}>
                            {sesi === null ? 'Sesi Baru' : `Ubah ${sesi.title}`}
                        </h2>

                        <div className={layout.formGrid}>
                            <div className="grid gap-1.5 sm:col-span-2">
                                <Label htmlFor="title">Judul sesi</Label>
                                <Input
                                    id="title"
                                    name="title"
                                    defaultValue={sesi?.title ?? ''}
                                    placeholder="Hari ke-1 — Dasar K3"
                                    required
                                />
                                <InputError message={errors.title} />
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="session_date">Tanggal</Label>
                                <Input
                                    id="session_date"
                                    name="session_date"
                                    type="date"
                                    min={batch.startDate}
                                    max={batch.endDate}
                                    defaultValue={
                                        sesi?.session_date ?? batch.startDate
                                    }
                                    required
                                />
                                <InputError message={errors.session_date} />
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="type">Jenis sesi</Label>
                                <select
                                    id="type"
                                    name="type"
                                    defaultValue={sesi?.type ?? 'teori'}
                                    className={SELECT}
                                >
                                    {types.map((t) => (
                                        <option key={t.value} value={t.value}>
                                            {t.label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={errors.type} />
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="start_time">Jam mulai</Label>
                                <Input
                                    id="start_time"
                                    name="start_time"
                                    type="time"
                                    defaultValue={
                                        sesi?.start_time ?? defaults.start_time
                                    }
                                    required
                                />
                                <InputError message={errors.start_time} />
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="end_time">Jam selesai</Label>
                                <Input
                                    id="end_time"
                                    name="end_time"
                                    type="time"
                                    defaultValue={
                                        sesi?.end_time ?? defaults.end_time
                                    }
                                    required
                                />
                                <InputError message={errors.end_time} />
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="mentor_id">Pengajar</Label>
                                <select
                                    id="mentor_id"
                                    name="mentor_id"
                                    defaultValue={sesi?.mentor_id ?? ''}
                                    className={SELECT}
                                >
                                    <option value="">Belum ditentukan</option>
                                    {mentorOptions.map((m) => (
                                        <option key={m.id} value={m.id}>
                                            {m.name}
                                        </option>
                                    ))}
                                </select>
                                {mentorOptions.length === 0 && (
                                    <p className="text-xs text-muted-foreground">
                                        Belum ada pengajar yang ditugaskan pada
                                        batch ini.
                                    </p>
                                )}
                                <InputError message={errors.mentor_id} />
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="room">Ruang</Label>
                                <Input
                                    id="room"
                                    name="room"
                                    defaultValue={sesi?.room ?? ''}
                                    placeholder="Ruang Teori 1"
                                />
                                <InputError message={errors.room} />
                            </div>

                            <div className="grid gap-1.5 sm:col-span-2">
                                <Label htmlFor="online_meeting_url">
                                    Tautan meeting
                                </Label>
                                <Input
                                    id="online_meeting_url"
                                    name="online_meeting_url"
                                    type="url"
                                    defaultValue={
                                        sesi?.online_meeting_url ?? ''
                                    }
                                    placeholder="https://meet.google.com/…"
                                />
                                <InputError
                                    message={errors.online_meeting_url}
                                />
                            </div>
                        </div>

                        <div className="flex flex-wrap gap-3">
                            <Button type="submit" disabled={processing}>
                                {sesi === null ? 'Tambah Sesi' : 'Simpan'}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={onClose}
                            >
                                Batal
                            </Button>
                        </div>
                    </>
                )}
            </Form>
        </div>
    );
}

export default function BatchSessions({
    batch,
    sessions,
    types,
    mentorOptions,
    defaults,
}: Props) {
    const [editing, setEditing] = useState<Sesi | null>(null);
    const [creating, setCreating] = useState(false);
    const { errors } = usePage<{ errors: Record<string, string> }>().props;

    const closeAll = () => {
        setEditing(null);
        setCreating(false);
    };

    const hariTanpaSesi = batch.dayCount - sessions.length;

    return (
        <>
            <Head title={`Sesi ${batch.code}`} />

            <div className={`${layout.page}`}>
                <Flash />

                {errors.session && (
                    <p className="rounded-md bg-rose-100 px-4 py-3 text-sm text-rose-800">
                        {errors.session}
                    </p>
                )}

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={`${text.pageTitle}`}>
                            Sesi · {batch.code}
                        </h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {batch.schemeName} · {batch.dayCount} hari ·{' '}
                            {sessions.length} sesi
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href={batchEdit(batch.id)}>Ubah Batch</Link>
                        </Button>
                        <Button
                            onClick={() => {
                                setCreating(true);
                                setEditing(null);
                            }}
                        >
                            Tambah Sesi
                        </Button>
                    </div>
                </div>

                {/*
                    Presensi dicatat per sesi. Batch tanpa sesi bukan
                    sekadar kosong: pemeriksaan kehadiran pada syarat
                    sertifikat ikut dilewati, sehingga sertifikatnya terbit
                    tanpa pernah diperiksa.
                */}
                {sessions.length === 0 && (
                    <div className="rounded-xl border border-ds-amber bg-ds-amber/40 px-4 py-3 text-[13px] text-ds-ink-soft">
                        Batch ini belum punya sesi. Presensi dicatat per sesi —
                        tanpa sesi, kehadiran tidak dapat direkam, dan
                        pemeriksaan kehadiran pada syarat sertifikat ikut
                        dilewati.
                    </div>
                )}

                <Form
                    {...generate.form(batch.id)}
                    className={`${surface.card} flex flex-wrap items-end gap-3 p-4`}
                >
                    {({ processing, errors: galat }) => (
                        <>
                            <div className="grid gap-1.5">
                                <Label htmlFor="gen_start">Jam mulai</Label>
                                <Input
                                    id="gen_start"
                                    name="start_time"
                                    type="time"
                                    defaultValue={defaults.start_time}
                                    className="w-32"
                                />
                                <InputError message={galat.start_time} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="gen_end">Jam selesai</Label>
                                <Input
                                    id="gen_end"
                                    name="end_time"
                                    type="time"
                                    defaultValue={defaults.end_time}
                                    className="w-32"
                                />
                                <InputError message={galat.end_time} />
                            </div>
                            <Button
                                type="submit"
                                variant="outline"
                                disabled={processing}
                            >
                                Buat sesi harian
                            </Button>
                            <p className={`flex-1 ${text.muted}`}>
                                Satu sesi untuk setiap hari batch yang belum
                                punya sesi
                                {hariTanpaSesi > 0 &&
                                    ` — ${hariTanpaSesi} hari masih kosong`}
                                . Menjalankannya dua kali tidak menggandakan apa
                                pun.
                            </p>
                        </>
                    )}
                </Form>

                {(creating || editing !== null) && (
                    <FormSesi
                        batch={batch}
                        sesi={editing}
                        types={types}
                        mentorOptions={mentorOptions}
                        defaults={defaults}
                        onClose={closeAll}
                    />
                )}

                <DataTable
                    rows={sessions}
                    rowKey={(s) => s.id}
                    empty="Belum ada sesi."
                    columns={[
                        {
                            header: 'Tanggal',
                            cell: (s) => (
                                <div>
                                    <p className="font-medium">
                                        {s.session_date}
                                    </p>
                                    <p className="text-xs text-ds-ink-faint">
                                        {s.start_time}–{s.end_time}
                                    </p>
                                </div>
                            ),
                        },
                        { header: 'Judul', cell: (s) => s.title },
                        {
                            header: 'Jenis',
                            cell: (s) => (
                                <StatusBadge label={s.typeLabel} tone="info" />
                            ),
                        },
                        {
                            header: 'Pengajar',
                            cell: (s) =>
                                s.mentorName ?? (
                                    <span className="text-ds-ink-faint">—</span>
                                ),
                        },
                        {
                            header: 'Presensi',
                            cell: (s) =>
                                s.attendanceCount > 0 ? (
                                    <StatusBadge
                                        label={`${s.attendanceCount} tercatat`}
                                        tone="success"
                                    />
                                ) : (
                                    <span className="text-ds-ink-faint">—</span>
                                ),
                        },
                        {
                            header: 'Aksi',
                            className: 'text-right',
                            cell: (s) => (
                                <div className="flex justify-end gap-1">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setEditing(s);
                                            setCreating(false);
                                        }}
                                        className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-blue-600 transition-colors hover:bg-ds-blue-50"
                                    >
                                        Ubah
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    `Hapus sesi "${s.title}"?`,
                                                )
                                            ) {
                                                hapus(destroy(s.id).url);
                                            }
                                        }}
                                        className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-rose-ink transition-colors hover:bg-ds-rose"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

BatchSessions.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Batch & Jadwal', href: batchesIndex().url },
        ]}
    >
        {page}
    </AppLayout>
);
