import { Form, Head, Link } from '@inertiajs/react';
import { Download, QrCode } from 'lucide-react';
import { useState } from 'react';
import { Flash } from '@/components/admin/flash';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { index } from '@/routes/mentor/batches';
import {
    attendance,
    material,
    qr,
    update as updateSession,
} from '@/routes/mentor/sessions';

interface Participant {
    enrollmentId: number;
    name: string | null;
    email: string | null;
    phone: string | null;
    attendance: { present: number; counted: number; percent: number };
}

interface RecordedAttendance {
    status: string;
    method: string;
    methodLabel: string;
    note: string | null;
    checkedInAt: string | null;
}

interface SessionRow {
    id: number;
    title: string;
    date: string;
    startTime: string;
    endTime: string;
    type: string;
    mentorName: string | null;
    room: string | null;
    onlineMeetingUrl: string | null;
    description: string | null;
    hasMaterial: boolean;
    recorded: number;
    qrExpired: boolean;
    attendance: Record<number, RecordedAttendance>;
}

const STATUSES = [
    { value: 'present', label: 'Hadir' },
    { value: 'late', label: 'Terlambat' },
    { value: 'absent', label: 'Tidak Hadir' },
    { value: 'excused', label: 'Izin' },
];

export default function MentorBatchShow({
    batch,
    participants,
    sessions,
}: {
    batch: {
        id: number;
        code: string;
        title: string | null;
        schemeName: string | null;
        startDate: string;
        endDate: string;
    };
    participants: Participant[];
    sessions: SessionRow[];
}) {
    const [openSession, setOpenSession] = useState<number | null>(null);
    const [showQr, setShowQr] = useState<number | null>(null);

    return (
        <>
            <Head title={`Batch ${batch.code}`} />

            <div className={layout.page}>
                <Flash />

                <div>
                    <Link
                        href={index()}
                        className={`${text.muted} hover:underline`}
                    >
                        Batch Saya
                    </Link>
                    <h1 className={`mt-1 ${text.pageTitle}`}>
                        {batch.schemeName ?? batch.title ?? batch.code}
                    </h1>
                    <p className={`mt-1 ${text.muted}`}>
                        {batch.code} · {batch.startDate} s.d. {batch.endDate} ·{' '}
                        {participants.length} peserta
                    </p>
                </div>

                <section className={`${surface.card} p-5`}>
                    <h2 className={text.sectionTitle}>Peserta</h2>
                    <p className={`mt-1 text-xs ${text.muted}`}>
                        Informasi pembayaran tidak ditampilkan di area mentor.
                    </p>

                    <ul className="mt-3 divide-y">
                        {participants.map((person) => (
                            <li
                                key={person.enrollmentId}
                                className="flex flex-wrap items-center gap-3 py-2.5 text-sm"
                            >
                                <span className="min-w-0 flex-1 font-medium">
                                    {person.name}
                                </span>
                                <span className="text-xs text-muted-foreground">
                                    {person.email}
                                </span>
                                <span className="text-xs text-muted-foreground">
                                    {person.phone}
                                </span>
                                <span className="w-28 text-right text-xs">
                                    Hadir {person.attendance.percent}%
                                    <span className="ml-1 text-muted-foreground">
                                        ({person.attendance.present}/
                                        {person.attendance.counted})
                                    </span>
                                </span>
                            </li>
                        ))}
                    </ul>
                </section>

                <section className="space-y-4">
                    <h2 className={text.sectionTitle}>Sesi</h2>

                    {sessions.map((session) => (
                        <div key={session.id} className={`${surface.card} p-5`}>
                            <div className="flex flex-wrap items-center gap-3">
                                <div className="min-w-0 flex-1">
                                    <p className="font-semibold">
                                        {session.title}
                                    </p>
                                    <p
                                        className={`mt-0.5 text-xs ${text.muted}`}
                                    >
                                        {session.date} · {session.startTime}–
                                        {session.endTime} · {session.type}
                                        {session.room && ` · ${session.room}`}
                                        {' · '}
                                        {session.recorded} presensi tercatat
                                    </p>
                                </div>

                                {session.hasMaterial && (
                                    <Button asChild size="sm" variant="outline">
                                        <a href={material(session.id).url}>
                                            <Download
                                                className="size-3.5"
                                                aria-hidden
                                            />
                                            Materi
                                        </a>
                                    </Button>
                                )}
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        setShowQr(
                                            showQr === session.id
                                                ? null
                                                : session.id,
                                        )
                                    }
                                >
                                    <QrCode className="size-3.5" aria-hidden />
                                    QR
                                </Button>
                                <Button
                                    size="sm"
                                    onClick={() =>
                                        setOpenSession(
                                            openSession === session.id
                                                ? null
                                                : session.id,
                                        )
                                    }
                                >
                                    Presensi
                                </Button>
                            </div>

                            {showQr === session.id && (
                                <div
                                    className={`mt-4 flex flex-col items-center ${surface.inset} p-5`}
                                >
                                    {/*
                                     * QR sesi yang harinya sudah lewat tidak
                                     * ditampilkan sama sekali. Gambarnya dulu
                                     * tetap tampil lengkap atas tautan yang
                                     * tanda tangannya sudah mati sejak tengah
                                     * malam — peserta memindainya dan hanya
                                     * mendapat 403.
                                     */}
                                    {session.qrExpired ? (
                                        <p
                                            className={`text-center ${text.muted}`}
                                        >
                                            QR presensi sesi ini sudah
                                            kedaluwarsa — ia hanya berlaku
                                            sampai penghujung hari sesinya (
                                            {session.date}). Catat kehadiran
                                            yang tertinggal lewat tombol
                                            Presensi.
                                        </p>
                                    ) : (
                                        <>
                                            <img
                                                src={qr(session.id).url}
                                                alt={`QR check-in ${session.title}`}
                                                width={240}
                                                height={240}
                                            />
                                            <p
                                                className={`mt-3 text-center text-xs ${text.muted}`}
                                            >
                                                Peserta memindai QR ini untuk
                                                mencatat kehadirannya sendiri.
                                                Berlaku sampai penghujung hari
                                                sesi.
                                            </p>
                                        </>
                                    )}
                                </div>
                            )}

                            {openSession === session.id && (
                                <Form
                                    {...attendance.form(session.id)}
                                    className={`mt-4 space-y-3 ${surface.inset} p-4`}
                                    options={{ preserveScroll: true }}
                                >
                                    {({ processing }) => (
                                        <>
                                            <ul className="space-y-2">
                                                {participants.map((person) => {
                                                    /*
                                                     * Yang sudah tercatat
                                                     * dipakai sebagai nilai
                                                     * awal. Sebelumnya semua
                                                     * baris selalu kembali ke
                                                     * "Hadir", sehingga mentor
                                                     * tidak dapat melihat
                                                     * siapa yang sudah
                                                     * memindai QR — dan
                                                     * menyimpan formulirnya
                                                     * menimpa pemindaian itu.
                                                     */
                                                    const tercatat =
                                                        session.attendance[
                                                            person.enrollmentId
                                                        ];

                                                    return (
                                                        <li
                                                            key={
                                                                person.enrollmentId
                                                            }
                                                            className="flex flex-wrap items-center gap-3"
                                                        >
                                                            <span className="min-w-0 flex-1 text-sm">
                                                                {person.name}
                                                                {tercatat?.method ===
                                                                    'qr' && (
                                                                    <span className="ml-2 rounded bg-emerald-50 px-1.5 py-0.5 text-[11px] font-medium text-emerald-700">
                                                                        Scan QR
                                                                        {tercatat.checkedInAt &&
                                                                            ` ${tercatat.checkedInAt}`}
                                                                    </span>
                                                                )}
                                                            </span>
                                                            <select
                                                                name={`attendance[${person.enrollmentId}][status]`}
                                                                defaultValue={
                                                                    tercatat?.status ??
                                                                    'present'
                                                                }
                                                                className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                                            >
                                                                {STATUSES.map(
                                                                    (
                                                                        option,
                                                                    ) => (
                                                                        <option
                                                                            key={
                                                                                option.value
                                                                            }
                                                                            value={
                                                                                option.value
                                                                            }
                                                                        >
                                                                            {
                                                                                option.label
                                                                            }
                                                                        </option>
                                                                    ),
                                                                )}
                                                            </select>
                                                            <Input
                                                                name={`attendance[${person.enrollmentId}][note]`}
                                                                placeholder="Catatan"
                                                                defaultValue={
                                                                    tercatat?.note ??
                                                                    ''
                                                                }
                                                                className="w-40"
                                                            />
                                                        </li>
                                                    );
                                                })}
                                            </ul>
                                            <Button
                                                type="submit"
                                                size="sm"
                                                disabled={processing}
                                            >
                                                Simpan Presensi
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            )}

                            <Form
                                {...updateSession.form(session.id)}
                                className="mt-4 grid gap-3 sm:grid-cols-2"
                                options={{ preserveScroll: true }}
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-1.5 sm:col-span-2">
                                            <Label
                                                htmlFor={`desc-${session.id}`}
                                            >
                                                Agenda sesi
                                            </Label>
                                            <textarea
                                                id={`desc-${session.id}`}
                                                name="description"
                                                rows={3}
                                                defaultValue={
                                                    session.description ?? ''
                                                }
                                                className="rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                            />
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label
                                                htmlFor={`url-${session.id}`}
                                            >
                                                Tautan meeting
                                            </Label>
                                            <Input
                                                id={`url-${session.id}`}
                                                name="online_meeting_url"
                                                defaultValue={
                                                    session.onlineMeetingUrl ??
                                                    ''
                                                }
                                            />
                                            {errors.online_meeting_url && (
                                                <p className="text-sm text-rose-600">
                                                    {errors.online_meeting_url}
                                                </p>
                                            )}
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label
                                                htmlFor={`mat-${session.id}`}
                                            >
                                                Unggah materi
                                            </Label>
                                            <Input
                                                id={`mat-${session.id}`}
                                                name="material"
                                                type="file"
                                            />
                                            {errors.material && (
                                                <p className="text-sm text-rose-600">
                                                    {errors.material}
                                                </p>
                                            )}
                                        </div>
                                        <div className="sm:col-span-2">
                                            <Button
                                                type="submit"
                                                size="sm"
                                                variant="outline"
                                                disabled={processing}
                                            >
                                                Simpan Sesi
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </div>
                    ))}
                </section>
            </div>
        </>
    );
}

MentorBatchShow.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/mentor' },
            { title: 'Batch Saya', href: '/mentor/batch' },
        ]}
    >
        {page}
    </AppLayout>
);
