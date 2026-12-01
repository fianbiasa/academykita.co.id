import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    BookOpen,
    CalendarDays,
    ChevronRight,
    ClipboardCheck,
    CreditCard,
    GraduationCap,
    Inbox,
    Layers,
    MapPin,
    MessageSquare,
    ScrollText,
    Ticket,
    Users,
} from 'lucide-react';
import { CalendarCard } from '@/components/admin/calendar-card';
import { BarChart, DonutChart, Sparkline } from '@/components/admin/charts';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { chip, layout, surface, text, type ChipTone } from '@/lib/theme';
import { index as batchesIndex } from '@/routes/admin/batches';
import { index as certificatesIndex } from '@/routes/admin/certificates';
import { index as documentsIndex } from '@/routes/admin/documents';
import { index as enrollmentsIndex } from '@/routes/admin/enrollments';
import { index as inquiriesIndex } from '@/routes/admin/inquiries';
import { index as messagesIndex } from '@/routes/admin/messages';
import { index as paymentsIndex } from '@/routes/admin/payments';
import { index as schemesIndex } from '@/routes/admin/schemes';
import { index as docsIndex } from '@/routes/docs';

interface Props {
    salam: { nama: string | null; peran: string | null };
    antrean: {
        documents: number;
        proofs: number;
        inquiries: number;
        messages: number;
        total: number;
    };
    antreanTren: {
        documents: number[];
        proofs: number[];
        inquiries: number[];
        messages: number[];
    };
    tanggalSibuk: string[];
    agenda: {
        title: string;
        subtitle: string | null;
        date: string;
        time: string | null;
        kind: string;
    }[];
    startingSoon: {
        code: string;
        schemeName: string;
        startDate: string;
        quota: number;
        status: string;
    }[];
    underMinimum: {
        code: string;
        schemeName: string;
        startDate: string;
        minParticipants: number | null;
    }[];
    recentInquiries: {
        id: number;
        companyName: string;
        contactName: string;
        participantCount: number | null;
        status: string;
        createdAt: string | null;
    }[];
    pendaftaranHarian: { date: string; label: string; count: number }[];
    komposisiStatus: { status: string; label: string; count: number }[];
    aktivitas: {
        id: number;
        actor: string | null;
        description: string | null;
        action: string;
        at: string | null;
    }[];
    konten: {
        publishedSchemes: number;
        draftPosts: number;
        openBatches: number;
        runningBatches: number;
    };
}

/**
 * Sapaan mengikuti jam di peramban staf, bukan jam server. Yang membaca
 * layar ini adalah orangnya, dan sore baginya tetap sore walau servernya
 * berpikir lain.
 */
/**
 * Nama sapaan, bukan nama lengkap.
 *
 * "Muhammad Rizki Rahmat Hidayat, S.T" membungkus menjadi tiga baris dan
 * membengkakkan kartu sapaan sampai dua kali tingginya. Gelar dibuang,
 * lalu diambil paling banyak dua kata pertama — cukup untuk terasa
 * disapa, tidak cukup untuk merusak tata letaknya.
 */
function panggilan(nama: string | null): string {
    if (!nama) {
        return 'Tim KITA';
    }

    return nama.split(',')[0].trim().split(/\s+/).slice(0, 2).join(' ');
}

function sapaan(): string {
    const jam = new Date().getHours();

    if (jam < 11) return 'Selamat pagi';
    if (jam < 15) return 'Selamat siang';
    if (jam < 18) return 'Selamat sore';

    return 'Selamat malam';
}

const PINTASAN: {
    label: string;
    href: string;
    icon: typeof Users;
    tone: ChipTone;
}[] = [
    {
        label: 'Pendaftaran',
        href: enrollmentsIndex().url,
        icon: Users,
        tone: 'blue',
    },
    {
        label: 'Berkas',
        href: documentsIndex().url,
        icon: ClipboardCheck,
        tone: 'mint',
    },
    {
        label: 'Pembayaran',
        href: paymentsIndex().url,
        icon: CreditCard,
        tone: 'violet',
    },
    {
        label: 'Batch',
        href: batchesIndex().url,
        icon: CalendarDays,
        tone: 'amber',
    },
    { label: 'Skema', href: schemesIndex().url, icon: Layers, tone: 'rose' },
    {
        label: 'Sertifikat',
        href: certificatesIndex().url,
        icon: GraduationCap,
        tone: 'blue',
    },
];

/** Nama hari dan bulan ringkas untuk kepingan tanggal di agenda. */
function kepinganTanggal(iso: string): { hari: string; tanggal: string } {
    const d = new Date(`${iso}T00:00:00`);

    return {
        hari: d.toLocaleDateString('id-ID', { month: 'short' }).toUpperCase(),
        tanggal: String(d.getDate()),
    };
}

export default function AdminDashboard({
    salam,
    antrean,
    antreanTren,
    tanggalSibuk,
    agenda,
    startingSoon,
    underMinimum,
    recentInquiries,
    pendaftaranHarian,
    komposisiStatus,
    aktivitas,
    konten,
}: Props) {
    const kartuAntrean: {
        label: string;
        value: number;
        note: string;
        href: string;
        icon: typeof Users;
        tone: ChipTone;
        tren: number[];
        garis: string;
    }[] = [
        {
            label: 'Berkas menunggu',
            value: antrean.documents,
            note: 'Perlu ditinjau staf',
            href: documentsIndex().url,
            icon: ClipboardCheck,
            tone: 'blue',
            tren: antreanTren.documents,
            garis: 'text-ds-blue-500',
        },
        {
            label: 'Bukti transfer',
            value: antrean.proofs,
            note: 'Menunggu dicocokkan',
            href: paymentsIndex().url,
            icon: CreditCard,
            tone: 'mint',
            tren: antreanTren.proofs,
            garis: 'text-ds-mint-ink',
        },
        {
            label: 'Permintaan korporat',
            value: antrean.inquiries,
            note: 'Belum dihubungi',
            href: inquiriesIndex({ query: { status: 'new' } }).url,
            icon: Inbox,
            tone: 'violet',
            tren: antreanTren.inquiries,
            garis: 'text-ds-violet-ink',
        },
        {
            label: 'Pesan masuk',
            value: antrean.messages,
            note: 'Belum dibaca',
            href: messagesIndex({ query: { status: 'new' } }).url,
            icon: MessageSquare,
            tone: 'amber',
            tren: antreanTren.messages,
            garis: 'text-ds-amber-ink',
        },
    ];

    return (
        <>
            <Head title="Dashboard" />

            <div className={layout.page}>
                <Flash />

                <div className="grid gap-5 xl:grid-cols-[1fr_20rem]">
                    <div className="min-w-0 space-y-5">
                        {/* Sapaan + dua pintu yang paling sering dicari. */}
                        <div className="grid gap-4 lg:grid-cols-[1.6fr_1fr]">
                            <section className="relative overflow-hidden rounded-2xl border border-ds-line bg-gradient-to-br from-ds-blue-100 via-ds-blue-50 to-white p-6 sm:p-7">
                                <div
                                    className="pointer-events-none absolute -top-10 -right-6 size-44 rounded-full bg-white/50 blur-2xl"
                                    aria-hidden
                                />

                                <p className="relative text-[13px] font-medium text-ds-blue-600">
                                    {salam.peran}
                                </p>
                                <h1 className="relative mt-1 text-2xl font-bold tracking-tight text-ds-ink sm:text-[28px]">
                                    {sapaan()}, {panggilan(salam.nama)}!
                                </h1>
                                <p className="relative mt-2 max-w-md text-[13px] text-ds-ink-soft">
                                    {antrean.total > 0 ? (
                                        <>
                                            Ada{' '}
                                            <span className="font-bold text-ds-blue-600">
                                                {antrean.total} hal
                                            </span>{' '}
                                            yang menunggu ditindaklanjuti hari
                                            ini.
                                        </>
                                    ) : (
                                        'Tidak ada yang menunggu ditindaklanjuti. Antrean bersih.'
                                    )}
                                </p>

                                <Link
                                    href={enrollmentsIndex()}
                                    className="shadow-ds relative mt-5 inline-flex items-center gap-2 rounded-xl bg-ds-blue-500 px-4 py-2.5 text-[13px] font-semibold text-white transition-colors hover:bg-ds-blue-600"
                                >
                                    Buka Pendaftaran
                                    <ArrowRight
                                        className="size-4"
                                        aria-hidden
                                    />
                                </Link>
                            </section>

                            <div className="grid gap-4">
                                <Link
                                    href={docsIndex()}
                                    className={`${surface.interactive} flex gap-3 p-4`}
                                >
                                    <span
                                        className={`grid size-9 shrink-0 place-items-center rounded-xl ${chip.violet}`}
                                    >
                                        <BookOpen
                                            className="size-[18px]"
                                            aria-hidden
                                        />
                                    </span>
                                    <span className="min-w-0">
                                        <span className="block text-[13px] font-bold text-ds-ink">
                                            Panduan Area Kerja
                                        </span>
                                        <span className="mt-0.5 block text-xs text-ds-ink-soft">
                                            Fungsi tiap menu dan langkah
                                            kerjanya.
                                        </span>
                                    </span>
                                </Link>

                                <div className={`${surface.card} p-4`}>
                                    <p className={text.label}>Katalog aktif</p>
                                    <div className="mt-3 grid grid-cols-2 gap-3">
                                        {[
                                            {
                                                n: konten.openBatches,
                                                l: 'batch dibuka',
                                            },
                                            {
                                                n: konten.runningBatches,
                                                l: 'berjalan',
                                            },
                                            {
                                                n: konten.publishedSchemes,
                                                l: 'skema terbit',
                                            },
                                            {
                                                n: konten.draftPosts,
                                                l: 'artikel draf',
                                            },
                                        ].map((baris) => (
                                            <div key={baris.l}>
                                                <p className="text-xl font-bold text-ds-ink tabular-nums">
                                                    {baris.n}
                                                </p>
                                                <p className="text-[11px] text-ds-ink-faint">
                                                    {baris.l}
                                                </p>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {/* Antrean yang menuntut tindakan. */}
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            {kartuAntrean.map((kartu) => (
                                <Link
                                    key={kartu.label}
                                    href={kartu.href}
                                    className={`${surface.interactive} p-5`}
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <p className="text-[13px] font-semibold text-ds-ink-soft">
                                            {kartu.label}
                                        </p>
                                        <span
                                            className={`grid size-9 shrink-0 place-items-center rounded-xl ${chip[kartu.tone]}`}
                                        >
                                            <kartu.icon
                                                className="size-[18px]"
                                                aria-hidden
                                            />
                                        </span>
                                    </div>

                                    <p className={`mt-3 ${text.stat}`}>
                                        {kartu.value}
                                    </p>
                                    <p className="mt-1 text-[11px] text-ds-ink-faint">
                                        {kartu.note}
                                    </p>

                                    <div className="mt-3">
                                        <Sparkline
                                            data={kartu.tren}
                                            className={kartu.garis}
                                            label={`${kartu.label}: baris baru sepekan terakhir`}
                                        />
                                    </div>
                                </Link>
                            ))}
                        </div>

                        {/* Pintasan. */}
                        <section className={`${surface.card} p-5`}>
                            <h2 className={text.sectionTitle}>Pintasan</h2>
                            <div className="mt-4 grid grid-cols-3 gap-2 sm:grid-cols-6">
                                {PINTASAN.map((pintasan) => (
                                    <Link
                                        key={pintasan.label}
                                        href={pintasan.href}
                                        className="flex flex-col items-center gap-2 rounded-xl p-3 text-center transition-colors hover:bg-ds-canvas"
                                    >
                                        <span
                                            className={`grid size-11 place-items-center rounded-full ${chip[pintasan.tone]}`}
                                        >
                                            <pintasan.icon
                                                className="size-5"
                                                aria-hidden
                                            />
                                        </span>
                                        <span className="text-[11px] font-medium text-ds-ink-soft">
                                            {pintasan.label}
                                        </span>
                                    </Link>
                                ))}
                            </div>
                        </section>

                        {/* Dua grafik berdampingan. */}
                        <div className="grid gap-4 lg:grid-cols-2">
                            <section className={`${surface.card} p-5`}>
                                <h2 className={text.sectionTitle}>
                                    Pendaftaran 14 hari
                                </h2>
                                <p className={`mt-0.5 ${text.muted}`}>
                                    Pendaftaran baru per hari.
                                </p>
                                <div className="mt-5">
                                    <BarChart
                                        data={pendaftaranHarian}
                                        label="Pendaftaran baru per hari, dua pekan terakhir"
                                    />
                                </div>
                            </section>

                            <section className={`${surface.card} p-5`}>
                                <h2 className={text.sectionTitle}>
                                    Pendaftaran menurut tahap
                                </h2>
                                <p className={`mt-0.5 ${text.muted}`}>
                                    Di tahap mana orang tertahan.
                                </p>
                                <div className="mt-5">
                                    <DonutChart
                                        slices={komposisiStatus}
                                        label="Sebaran pendaftaran menurut status"
                                    />
                                </div>
                            </section>
                        </div>

                        <section className={`${surface.card} overflow-hidden`}>
                            <div className="flex items-center justify-between gap-3 border-b border-ds-line px-5 py-4">
                                <h2 className={text.sectionTitle}>
                                    Batch dimulai dalam 7 hari
                                </h2>
                                <Link
                                    href={batchesIndex()}
                                    className="text-[13px] font-medium text-ds-blue-600 hover:underline"
                                >
                                    Lihat semua
                                </Link>
                            </div>
                            <div className="p-5 pt-0">
                                <DataTable
                                    rows={startingSoon}
                                    rowKey={(row) => row.code}
                                    empty="Tidak ada batch yang dimulai minggu ini."
                                    columns={[
                                        {
                                            header: 'Kode',
                                            cell: (row) => (
                                                <span className={text.mono}>
                                                    {row.code}
                                                </span>
                                            ),
                                        },
                                        {
                                            header: 'Skema',
                                            cell: (row) => row.schemeName,
                                        },
                                        {
                                            header: 'Mulai',
                                            cell: (row) =>
                                                formatDate(row.startDate),
                                        },
                                        {
                                            header: 'Kuota',
                                            cell: (row) => row.quota,
                                        },
                                        {
                                            header: 'Status',
                                            cell: (row) => (
                                                <StatusBadge
                                                    label={row.status}
                                                />
                                            ),
                                        },
                                    ]}
                                />
                            </div>
                        </section>

                        <section className={`${surface.card} overflow-hidden`}>
                            <div className="flex items-center justify-between gap-3 border-b border-ds-line px-5 py-4">
                                <h2 className={text.sectionTitle}>
                                    Permintaan korporat terbaru
                                </h2>
                                <Link
                                    href={inquiriesIndex()}
                                    className="text-[13px] font-medium text-ds-blue-600 hover:underline"
                                >
                                    Lihat semua
                                </Link>
                            </div>
                            <div className="p-5 pt-0">
                                <DataTable
                                    rows={recentInquiries}
                                    rowKey={(row) => row.id}
                                    empty="Belum ada permintaan korporat yang menunggu."
                                    columns={[
                                        {
                                            header: 'Perusahaan',
                                            cell: (row) => row.companyName,
                                        },
                                        {
                                            header: 'PIC',
                                            cell: (row) => row.contactName,
                                        },
                                        {
                                            header: 'Peserta',
                                            cell: (row) =>
                                                row.participantCount ?? '-',
                                        },
                                        {
                                            header: 'Status',
                                            cell: (row) => (
                                                <StatusBadge
                                                    label={row.status}
                                                    tone="warning"
                                                />
                                            ),
                                        },
                                        {
                                            header: 'Masuk',
                                            cell: (row) =>
                                                formatDate(row.createdAt),
                                        },
                                    ]}
                                />
                            </div>
                        </section>
                    </div>

                    {/* Lajur kanan: agenda, peringatan, jejak. */}
                    <aside className="space-y-5">
                        <CalendarCard tanggalSibuk={tanggalSibuk} />

                        <section className={`${surface.card} p-5`}>
                            <div className="flex items-center justify-between gap-3">
                                <h2 className={text.sectionTitle}>
                                    Agenda 7 hari
                                </h2>
                                <Link
                                    href={batchesIndex()}
                                    className="text-[13px] font-medium text-ds-blue-600 hover:underline"
                                >
                                    Jadwal
                                </Link>
                            </div>

                            {agenda.length === 0 ? (
                                <p className={`mt-3 ${text.muted}`}>
                                    Tidak ada agenda minggu ini.
                                </p>
                            ) : (
                                <ul className="mt-4 space-y-3">
                                    {agenda.map((item, i) => {
                                        const tgl = kepinganTanggal(item.date);

                                        return (
                                            <li
                                                key={`${item.date}-${item.title}-${i}`}
                                                className="flex gap-3 rounded-xl border border-ds-line p-3"
                                            >
                                                <span className="grid size-11 shrink-0 place-items-center rounded-lg bg-ds-canvas text-center">
                                                    <span className="block text-[10px] font-semibold text-ds-ink-faint">
                                                        {tgl.hari}
                                                    </span>
                                                    <span className="block text-[15px] leading-none font-bold text-ds-ink">
                                                        {tgl.tanggal}
                                                    </span>
                                                </span>

                                                <span className="min-w-0 flex-1">
                                                    <span className="block truncate text-[13px] font-semibold text-ds-ink">
                                                        {item.title}
                                                    </span>
                                                    <span className="mt-0.5 flex items-center gap-1.5 text-[11px] text-ds-ink-faint">
                                                        {item.kind ===
                                                        'acara' ? (
                                                            <Ticket
                                                                className="size-3"
                                                                aria-hidden
                                                            />
                                                        ) : (
                                                            <MapPin
                                                                className="size-3"
                                                                aria-hidden
                                                            />
                                                        )}
                                                        <span className="truncate">
                                                            {[
                                                                item.time,
                                                                item.subtitle,
                                                            ]
                                                                .filter(Boolean)
                                                                .join(' · ') ||
                                                                'Batch dimulai'}
                                                        </span>
                                                    </span>
                                                </span>
                                            </li>
                                        );
                                    })}
                                </ul>
                            )}
                        </section>

                        {underMinimum.length > 0 && (
                            <section className={`${surface.card} p-5`}>
                                <h2 className="flex items-center gap-2 text-[15px] font-bold text-ds-ink">
                                    <AlertTriangle
                                        className="size-4 text-ds-amber-ink"
                                        aria-hidden
                                    />
                                    Belum tentu memenuhi minimum
                                </h2>
                                <ul className="mt-4 space-y-3">
                                    {underMinimum.map((batch) => (
                                        <li
                                            key={batch.code}
                                            className="rounded-xl bg-ds-amber/60 p-3"
                                        >
                                            <p className="truncate text-[13px] font-semibold text-ds-ink">
                                                {batch.schemeName}
                                            </p>
                                            <p className="mt-0.5 text-[11px] text-ds-ink-soft">
                                                {batch.code} ·{' '}
                                                {formatDate(batch.startDate)} ·
                                                min {batch.minParticipants}{' '}
                                                peserta
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}

                        <section className={`${surface.card} p-5`}>
                            <h2 className={text.sectionTitle}>
                                Aktivitas terbaru
                            </h2>

                            {aktivitas.length === 0 ? (
                                <p className={`mt-3 ${text.muted}`}>
                                    Belum ada aktivitas tercatat.
                                </p>
                            ) : (
                                <ul className="mt-4 space-y-4">
                                    {aktivitas.map((log) => (
                                        <li key={log.id} className="flex gap-3">
                                            <span
                                                className={`mt-0.5 grid size-7 shrink-0 place-items-center rounded-lg ${chip.blue}`}
                                            >
                                                <ScrollText
                                                    className="size-3.5"
                                                    aria-hidden
                                                />
                                            </span>
                                            <span className="min-w-0 flex-1">
                                                <span className="block text-[13px] leading-snug text-ds-ink">
                                                    {log.description ??
                                                        log.action}
                                                </span>
                                                <span className="mt-0.5 block text-[11px] text-ds-ink-faint">
                                                    {[log.actor, log.at]
                                                        .filter(Boolean)
                                                        .join(' · ')}
                                                </span>
                                            </span>
                                            <ChevronRight
                                                className="mt-1 size-3.5 shrink-0 text-ds-ink-faint"
                                                aria-hidden
                                            />
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>
                    </aside>
                </div>
            </div>
        </>
    );
}

AdminDashboard.layout = (page: React.ReactNode) => (
    <AppLayout breadcrumbs={[{ title: 'Dashboard', href: '/admin' }]}>
        {page}
    </AppLayout>
);
