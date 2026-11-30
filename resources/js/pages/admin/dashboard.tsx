import { Head, Link } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    BookOpen,
    CalendarDays,
    ClipboardCheck,
    CreditCard,
    GraduationCap,
    Inbox,
    Layers,
    Newspaper,
    ScrollText,
    Users,
} from 'lucide-react';
import { BarChart, DonutChart } from '@/components/admin/charts';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import AppLayout from '@/layouts/app-layout';
import { formatDate } from '@/lib/format';
import { layout, surface, text } from '@/lib/theme';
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
function sapaan(): string {
    const jam = new Date().getHours();

    if (jam < 11) return 'Selamat pagi';
    if (jam < 15) return 'Selamat siang';
    if (jam < 18) return 'Selamat sore';

    return 'Selamat malam';
}

const PINTASAN = [
    { label: 'Pendaftaran', href: enrollmentsIndex(), icon: Users },
    {
        label: 'Verifikasi Berkas',
        href: documentsIndex(),
        icon: ClipboardCheck,
    },
    { label: 'Pembayaran', href: paymentsIndex(), icon: CreditCard },
    { label: 'Batch & Jadwal', href: batchesIndex(), icon: CalendarDays },
    { label: 'Skema', href: schemesIndex(), icon: Layers },
    { label: 'Sertifikat', href: certificatesIndex(), icon: GraduationCap },
];

export default function AdminDashboard({
    salam,
    antrean,
    startingSoon,
    underMinimum,
    recentInquiries,
    pendaftaranHarian,
    komposisiStatus,
    aktivitas,
    konten,
}: Props) {
    const kartuAntrean = [
        {
            label: 'Berkas menunggu ditinjau',
            value: antrean.documents,
            note: 'KTP, ijazah, dan syarat lainnya',
            href: documentsIndex(),
            icon: ClipboardCheck,
        },
        {
            label: 'Bukti transfer menunggu',
            value: antrean.proofs,
            note: 'Transfer manual, perlu dicocokkan',
            href: paymentsIndex(),
            icon: CreditCard,
        },
        {
            label: 'Permintaan korporat baru',
            value: antrean.inquiries,
            note: 'Belum dihubungi sama sekali',
            href: inquiriesIndex({ query: { status: 'new' } }),
            icon: Inbox,
        },
        {
            label: 'Pesan belum dibaca',
            value: antrean.messages,
            note: 'Dari formulir kontak situs',
            href: messagesIndex({ query: { status: 'new' } }),
            icon: Newspaper,
        },
    ];

    return (
        <>
            <Head title="Dashboard Operasional" />

            <div className={layout.page}>
                <Flash />

                {/* Sapaan dan dua pintu yang paling sering dicari. */}
                <div className="grid gap-4 lg:grid-cols-[1fr_20rem]">
                    <section className="relative overflow-hidden rounded-2xl bg-kita-navy-900 p-6 text-white sm:p-8">
                        <div
                            className="pointer-events-none absolute -top-16 -right-10 size-56 rounded-full bg-kita-green-500/15 blur-2xl"
                            aria-hidden
                        />
                        <div
                            className="pointer-events-none absolute right-24 -bottom-20 size-48 rounded-full bg-kita-navy-400/20 blur-2xl"
                            aria-hidden
                        />

                        <p className="relative text-sm text-kita-navy-100">
                            {salam.peran}
                        </p>
                        <h1 className="relative mt-1 text-2xl font-bold sm:text-3xl">
                            {sapaan()}, {salam.nama ?? 'Tim KITA'}.
                        </h1>

                        <p className="relative mt-3 max-w-lg text-sm text-kita-navy-100">
                            {antrean.total > 0 ? (
                                <>
                                    Ada{' '}
                                    <span className="font-bold text-kita-green-300">
                                        {antrean.total} hal
                                    </span>{' '}
                                    yang menunggu ditindaklanjuti hari ini.
                                </>
                            ) : (
                                'Tidak ada yang menunggu ditindaklanjuti. Antrean bersih.'
                            )}
                        </p>

                        <div className="relative mt-5 flex flex-wrap gap-2">
                            <Link
                                href={enrollmentsIndex()}
                                className="inline-flex items-center gap-2 rounded-lg bg-kita-green-500 px-4 py-2 text-sm font-bold text-kita-navy-950 transition-colors hover:bg-kita-green-hover"
                            >
                                Buka Pendaftaran
                                <ArrowRight className="size-4" aria-hidden />
                            </Link>
                            <Link
                                href={batchesIndex()}
                                className="inline-flex items-center gap-2 rounded-lg border border-white/25 px-4 py-2 text-sm font-semibold transition-colors hover:bg-white/10"
                            >
                                Batch & Jadwal
                            </Link>
                        </div>
                    </section>

                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-1">
                        <Link
                            href={docsIndex()}
                            className={`${surface.card} group flex gap-3 p-4 transition-colors hover:border-kita-navy-400`}
                        >
                            <span className="grid size-9 shrink-0 place-items-center rounded-lg bg-kita-green-100 text-kita-green-700">
                                <BookOpen className="size-4" aria-hidden />
                            </span>
                            <span className="min-w-0">
                                <span className="block text-sm font-bold text-kita-navy-900">
                                    Panduan Area Kerja
                                </span>
                                <span className={`mt-0.5 block ${text.muted}`}>
                                    Fungsi tiap menu dan langkah kerjanya.
                                </span>
                            </span>
                        </Link>

                        <div className={`${surface.card} p-4`}>
                            <p className={text.label}>KATALOG AKTIF</p>
                            <div className="mt-2 grid grid-cols-2 gap-3">
                                <div>
                                    <p className="text-2xl font-bold tabular-nums">
                                        {konten.openBatches}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        batch dibuka
                                    </p>
                                </div>
                                <div>
                                    <p className="text-2xl font-bold tabular-nums">
                                        {konten.runningBatches}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        batch berjalan
                                    </p>
                                </div>
                                <div>
                                    <p className="text-2xl font-bold tabular-nums">
                                        {konten.publishedSchemes}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        skema terbit
                                    </p>
                                </div>
                                <div>
                                    <p className="text-2xl font-bold tabular-nums">
                                        {konten.draftPosts}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        artikel draf
                                    </p>
                                </div>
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
                            className={`${surface.card} p-5 transition-colors hover:border-kita-navy-400`}
                        >
                            <div className="flex items-start justify-between gap-3">
                                <p className="text-sm font-medium text-kita-navy-700">
                                    {kartu.label}
                                </p>
                                <span
                                    className={`grid size-9 shrink-0 place-items-center rounded-lg ${
                                        kartu.value > 0
                                            ? 'bg-kita-green-100 text-kita-green-700'
                                            : 'bg-kita-navy-50 text-kita-navy-400'
                                    }`}
                                >
                                    <kartu.icon
                                        className="size-4"
                                        aria-hidden
                                    />
                                </span>
                            </div>
                            <p className="mt-3 text-3xl font-bold tabular-nums">
                                {kartu.value}
                            </p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                {kartu.note}
                            </p>
                        </Link>
                    ))}
                </div>

                {/* Pintasan. */}
                <section className={`${surface.card} p-5`}>
                    <h2 className={text.sectionTitle}>Pintasan</h2>
                    <div className="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-6">
                        {PINTASAN.map((pintasan) => (
                            <Link
                                key={pintasan.label}
                                href={pintasan.href}
                                className="flex flex-col items-center gap-2 rounded-lg p-3 text-center transition-colors hover:bg-kita-navy-50"
                            >
                                <span className="grid size-10 place-items-center rounded-full bg-kita-navy-50 text-kita-navy-600">
                                    <pintasan.icon
                                        className="size-5"
                                        aria-hidden
                                    />
                                </span>
                                <span className="text-xs font-medium text-kita-navy-700">
                                    {pintasan.label}
                                </span>
                            </Link>
                        ))}
                    </div>
                </section>

                <div className="grid gap-6 xl:grid-cols-[1fr_22rem]">
                    <div className="space-y-6">
                        <section className={`${surface.card} p-5`}>
                            <h2 className={text.sectionTitle}>
                                Pendaftaran 14 hari terakhir
                            </h2>
                            <p className={`mt-0.5 ${text.muted}`}>
                                Jumlah pendaftaran baru per hari.
                            </p>
                            <div className="mt-5">
                                <BarChart
                                    data={pendaftaranHarian}
                                    label="Pendaftaran baru per hari, dua pekan terakhir"
                                />
                            </div>
                        </section>

                        <section>
                            <div className="mb-3 flex items-center justify-between">
                                <h2 className={text.sectionTitle}>
                                    Batch dimulai dalam 7 hari
                                </h2>
                                <Link
                                    href={batchesIndex()}
                                    className="text-sm text-muted-foreground hover:underline"
                                >
                                    Lihat semua
                                </Link>
                            </div>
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
                                            <StatusBadge label={row.status} />
                                        ),
                                    },
                                ]}
                            />
                        </section>

                        <section>
                            <div className="mb-3 flex items-center justify-between">
                                <h2 className={text.sectionTitle}>
                                    Permintaan korporat terbaru
                                </h2>
                                <Link
                                    href={inquiriesIndex()}
                                    className="text-sm text-muted-foreground hover:underline"
                                >
                                    Lihat semua
                                </Link>
                            </div>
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
                        </section>
                    </div>

                    <div className="space-y-6">
                        <section className={`${surface.card} p-5`}>
                            <h2 className={text.sectionTitle}>
                                Pendaftaran menurut tahap
                            </h2>
                            <p className={`mt-0.5 ${text.muted}`}>
                                Di tahap mana orang paling banyak tertahan.
                            </p>
                            <div className="mt-5">
                                <DonutChart
                                    slices={komposisiStatus}
                                    label="Sebaran pendaftaran menurut status"
                                />
                            </div>
                        </section>

                        {underMinimum.length > 0 && (
                            <section className="rounded-xl border border-amber-300 bg-amber-50 p-5">
                                <h2 className="flex items-center gap-2 text-base font-semibold text-amber-900">
                                    <AlertTriangle
                                        className="size-4"
                                        aria-hidden
                                    />
                                    Belum tentu memenuhi minimum
                                </h2>
                                <ul className="mt-3 space-y-3">
                                    {underMinimum.map((batch) => (
                                        <li
                                            key={batch.code}
                                            className="text-sm"
                                        >
                                            <p className="font-semibold text-amber-900">
                                                {batch.schemeName}
                                            </p>
                                            <p className="text-xs text-amber-800">
                                                {batch.code} ·{' '}
                                                {formatDate(batch.startDate)} ·
                                                minimum {batch.minParticipants}{' '}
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
                                        <li
                                            key={log.id}
                                            className="flex gap-3 text-sm"
                                        >
                                            <span className="mt-0.5 grid size-7 shrink-0 place-items-center rounded-full bg-kita-navy-50 text-kita-navy-500">
                                                <ScrollText
                                                    className="size-3.5"
                                                    aria-hidden
                                                />
                                            </span>
                                            <span className="min-w-0">
                                                <span className="block text-kita-navy-800">
                                                    {log.description ??
                                                        log.action}
                                                </span>
                                                <span className="mt-0.5 block text-xs text-muted-foreground">
                                                    {[log.actor, log.at]
                                                        .filter(Boolean)
                                                        .join(' · ')}
                                                </span>
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>
                    </div>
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
