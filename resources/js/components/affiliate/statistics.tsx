import { DataTable } from '@/components/admin/data-table';
import { formatRupiah } from '@/lib/format';

export interface StatistikData {
    periodDays: number;
    summary: {
        clicks: number;
        uniqueVisitors: number;
        conversions: number;
        conversionRate: string;
        clicksAllTime: number;
        conversionsAllTime: number;
    };
    daily: {
        date: string;
        label: string;
        clicks: number;
        conversions: number;
    }[];
    sources: { name: string; clicks: number; visitors: number }[];
    landingPages: { name: string; clicks: number; visitors: number }[];
    devices: { name: string; clicks: number; visitors: number }[];
    earnings: {
        pending: string;
        matured: string;
        paid: string;
        cancelled: string;
    };
}

/**
 * Grafik batang harian, digambar langsung sebagai SVG.
 *
 * Tanpa pustaka grafik: satu-satunya yang dibutuhkan halaman ini adalah
 * deret batang dan penanda konversi, dan menambah ratusan kilobita
 * dependensi untuk itu tidak sepadan.
 *
 * Hari tanpa klik tetap digambar sebagai batang nol. Grafik yang
 * melompati hari kosong memampatkan sumbu waktunya dan membuat bentuknya
 * berbohong tentang irama kedatangan.
 */
function GrafikHarian({ daily }: { daily: StatistikData['daily'] }) {
    const maksimum = Math.max(1, ...daily.map((d) => d.clicks));
    const lebarBatang = 100 / Math.max(daily.length, 1);

    return (
        <figure>
            <svg
                viewBox="0 0 100 32"
                preserveAspectRatio="none"
                className="h-40 w-full"
                role="img"
                aria-label={`Klik harian ${daily.length} hari terakhir, tertinggi ${maksimum} klik`}
            >
                {daily.map((hari, index) => {
                    const tinggi = (hari.clicks / maksimum) * 28;

                    return (
                        <g key={hari.date}>
                            <rect
                                x={index * lebarBatang + lebarBatang * 0.15}
                                y={30 - tinggi}
                                width={lebarBatang * 0.7}
                                height={Math.max(tinggi, 0.3)}
                                className="fill-kita-navy-300"
                            />
                            {hari.conversions > 0 && (
                                <circle
                                    cx={index * lebarBatang + lebarBatang * 0.5}
                                    cy={30 - tinggi - 1.6}
                                    r={0.9}
                                    className="fill-kita-green-600"
                                />
                            )}
                        </g>
                    );
                })}
                <line
                    x1="0"
                    y1="30"
                    x2="100"
                    y2="30"
                    className="stroke-kita-navy-200"
                    strokeWidth="0.2"
                />
            </svg>
            <figcaption className="mt-2 flex flex-wrap justify-between gap-2 text-xs text-muted-foreground">
                <span>{daily[0]?.label}</span>
                <span className="flex items-center gap-3">
                    <span className="flex items-center gap-1">
                        <span className="inline-block size-2 rounded-xs bg-kita-navy-300" />
                        klik
                    </span>
                    <span className="flex items-center gap-1">
                        <span className="inline-block size-2 rounded-full bg-kita-green-600" />
                        ada konversi
                    </span>
                </span>
                <span>{daily[daily.length - 1]?.label}</span>
            </figcaption>
        </figure>
    );
}

function Kartu({
    label,
    nilai,
    catatan,
    sorot,
}: {
    label: string;
    nilai: string;
    catatan?: string;
    sorot?: boolean;
}) {
    return (
        <div
            className={
                sorot
                    ? 'rounded-xl border border-kita-green-500 p-4'
                    : 'rounded-xl border p-4'
            }
        >
            <p className="text-xs text-muted-foreground">{label}</p>
            <p
                className={
                    sorot
                        ? 'mt-1 text-lg font-semibold text-kita-green-700'
                        : 'mt-1 text-lg font-semibold'
                }
            >
                {nilai}
            </p>
            {catatan && (
                <p className="mt-1 text-xs text-muted-foreground">{catatan}</p>
            )}
        </div>
    );
}

function Rincian({
    judul,
    kosong,
    rows,
}: {
    judul: string;
    kosong: string;
    rows: { name: string; clicks: number; visitors: number }[];
}) {
    return (
        <section className="space-y-3">
            <h3 className="text-sm font-semibold">{judul}</h3>
            <DataTable
                rows={rows}
                rowKey={(row) => row.name}
                empty={kosong}
                columns={[
                    { header: 'Nama', cell: (row) => row.name },
                    { header: 'Klik', cell: (row) => `${row.clicks}` },
                    {
                        header: 'Pengunjung',
                        className: 'text-right',
                        cell: (row) => `${row.visitors}`,
                    },
                ]}
            />
        </section>
    );
}

export function Statistik({ data }: { data: StatistikData }) {
    const { summary, earnings } = data;

    return (
        <div className="flex flex-col gap-6">
            <div className="grid gap-4 sm:grid-cols-4">
                <Kartu
                    label={`Klik (${data.periodDays} hari)`}
                    nilai={`${summary.clicks}`}
                    catatan={`${summary.clicksAllTime} sejak awal`}
                />
                <Kartu
                    label="Pengunjung unik"
                    nilai={`${summary.uniqueVisitors}`}
                    catatan="dihitung per hari"
                />
                <Kartu
                    label="Konversi"
                    nilai={`${summary.conversions}`}
                    catatan={`${summary.conversionsAllTime} sejak awal`}
                />
                <Kartu
                    label="Tingkat konversi"
                    nilai={`${summary.conversionRate}%`}
                    catatan="dari pengunjung unik"
                    sorot
                />
            </div>

            <section className="rounded-xl border p-5">
                <h3 className="text-sm font-semibold">
                    Klik harian · {data.periodDays} hari terakhir
                </h3>
                <div className="mt-4">
                    <GrafikHarian daily={data.daily} />
                </div>
            </section>

            <div className="grid gap-4 sm:grid-cols-4">
                <Kartu
                    label="Komisi masa tahan"
                    nilai={formatRupiah(earnings.pending)}
                />
                <Kartu
                    label="Siap dicairkan"
                    nilai={formatRupiah(earnings.matured)}
                    sorot
                />
                <Kartu
                    label="Sudah dibayar"
                    nilai={formatRupiah(earnings.paid)}
                />
                <Kartu
                    label="Dibatalkan"
                    nilai={formatRupiah(earnings.cancelled)}
                />
            </div>

            <div className="grid gap-6 lg:grid-cols-3">
                <Rincian
                    judul="Asal kedatangan"
                    kosong="Belum ada klik."
                    rows={data.sources}
                />
                <Rincian
                    judul="Halaman tujuan"
                    kosong="Belum ada klik."
                    rows={data.landingPages}
                />
                <Rincian
                    judul="Perangkat"
                    kosong="Belum ada klik."
                    rows={data.devices}
                />
            </div>
        </div>
    );
}
