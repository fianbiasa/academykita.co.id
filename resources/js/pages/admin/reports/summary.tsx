import { Head } from '@inertiajs/react';
import { Banknote, TrendingDown, TrendingUp, Users } from 'lucide-react';
import { ReportNav } from '@/components/admin/report-nav';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { layout, surface, text } from '@/lib/theme';

interface Bulan {
    bulan: string;
    label: string;
    total: number;
    transaksi: number;
}

interface Props {
    revenue: {
        thisMonth: number;
        lastMonth: number;
        changePercent: number | null;
        monthly: Bulan[];
    };
    conversion: {
        total: number;
        verified: number;
        cancelled: number;
        percent: number | null;
    };
    occupancy: {
        batches: number;
        participants: number;
        averagePerBatch: number | null;
    };
}

/**
 * Grafik batang sederhana, digambar dengan div.
 *
 * Tidak memakai pustaka grafik: satu grafik batang tidak sepadan dengan
 * tambahan dependensi, dan versi ini tetap terbaca pembaca layar lewat
 * tabel yang menyertainya.
 */
function GrafikBulanan({ data }: { data: Bulan[] }) {
    const tertinggi = Math.max(...data.map((d) => d.total), 1);

    return (
        <div className={`${surface.card} p-5`}>
            <h2 className={text.sectionTitle}>Pendapatan 12 bulan terakhir</h2>

            <div className="mt-5 flex h-40 items-stretch gap-1.5">
                {data.map((bulan) => (
                    <div
                        key={bulan.bulan}
                        /*
                         * h-full pada kolomnya WAJIB. Tinggi batang di
                         * bawah dinyatakan dalam persen, dan persen tanpa
                         * acuan tinggi pada induknya bernilai nol —
                         * grafiknya tampil kosong tanpa galat apa pun.
                         */
                        className="flex h-full flex-1 flex-col items-center justify-end gap-1.5"
                        title={`${bulan.label}: ${formatRupiah(bulan.total)}`}
                    >
                        <div
                            className="w-full shrink-0 rounded-t bg-primary/80"
                            style={{
                                height: `${Math.max((bulan.total / tertinggi) * 100, 2)}%`,
                            }}
                        />
                        <span className="shrink-0 text-[10px] text-muted-foreground">
                            {bulan.label.split(' ')[0]}
                        </span>
                    </div>
                ))}
            </div>

            <table className="sr-only">
                <caption>Pendapatan per bulan</caption>
                <tbody>
                    {data.map((bulan) => (
                        <tr key={bulan.bulan}>
                            <th scope="row">{bulan.label}</th>
                            <td>{formatRupiah(bulan.total)}</td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

export default function ReportSummary({
    revenue,
    conversion,
    occupancy,
}: Props) {
    const naik = (revenue.changePercent ?? 0) >= 0;

    return (
        <>
            <Head title="Laporan — Ringkasan" />

            <div className={layout.page}>
                <div>
                    <h1 className={text.pageTitle}>Laporan Manajemen</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Angka besar yang menggambarkan keadaan lembaga.
                    </p>
                </div>

                <ReportNav />

                <div className="grid gap-4 sm:grid-cols-3">
                    <div className={`${surface.card} p-5`}>
                        <Banknote
                            className="size-5 text-muted-foreground"
                            aria-hidden
                        />
                        <p className="mt-3 text-2xl font-bold">
                            {formatRupiah(revenue.thisMonth)}
                        </p>
                        <p className={text.muted}>Pendapatan bulan ini</p>
                        {revenue.changePercent !== null ? (
                            <p
                                className={`mt-2 flex items-center gap-1.5 text-xs ${
                                    naik
                                        ? 'text-emerald-600 dark:text-emerald-400'
                                        : 'text-rose-600 dark:text-rose-400'
                                }`}
                            >
                                {naik ? (
                                    <TrendingUp
                                        className="size-3.5"
                                        aria-hidden
                                    />
                                ) : (
                                    <TrendingDown
                                        className="size-3.5"
                                        aria-hidden
                                    />
                                )}
                                {naik ? '+' : ''}
                                {revenue.changePercent}% dari bulan lalu
                            </p>
                        ) : (
                            <p className="mt-2 text-xs text-muted-foreground">
                                Belum ada pembanding bulan lalu
                            </p>
                        )}
                    </div>

                    <div className={`${surface.card} p-5`}>
                        <Users
                            className="size-5 text-muted-foreground"
                            aria-hidden
                        />
                        <p className="mt-3 text-2xl font-bold">
                            {conversion.percent === null
                                ? '—'
                                : `${conversion.percent}%`}
                        </p>
                        <p className={text.muted}>
                            Pendaftaran sampai terverifikasi
                        </p>
                        <p className="mt-2 text-xs text-muted-foreground">
                            {conversion.verified} dari {conversion.total}{' '}
                            pendaftaran · {conversion.cancelled} batal
                        </p>
                    </div>

                    <div className={`${surface.card} p-5`}>
                        <Users
                            className="size-5 text-muted-foreground"
                            aria-hidden
                        />
                        <p className="mt-3 text-2xl font-bold">
                            {occupancy.averagePerBatch ?? '—'}
                        </p>
                        <p className={text.muted}>
                            Rata-rata peserta per batch
                        </p>
                        <p className="mt-2 text-xs text-muted-foreground">
                            {occupancy.participants} peserta pada{' '}
                            {occupancy.batches} batch terakhir
                        </p>
                    </div>
                </div>

                <GrafikBulanan data={revenue.monthly} />
            </div>
        </>
    );
}

ReportSummary.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
