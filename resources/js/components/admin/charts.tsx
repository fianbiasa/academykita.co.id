/**
 * Grafik kecil untuk area kerja.
 *
 * Digambar sebagai SVG biasa, bukan dengan pustaka grafik. Pustaka
 * grafik yang ringan sekalipun menambah ratusan kilobyte pada berkas
 * yang dimuat setiap kali staf membuka dashboard — dan yang dibutuhkan
 * di sini hanya batang dan lingkaran.
 *
 * Warnanya datang dari `currentColor`, sehingga seluruh pewarnaan tetap
 * diatur kelas Tailwind dan ikut berganti bersama tema.
 */

interface Bar {
    label: string;
    count: number;
}

/**
 * Diagram batang mendatar untuk deret harian.
 *
 * Sumbu Y selalu dimulai dari nol. Grafik yang memotong dasarnya
 * membesar-besarkan selisih kecil — tiga pendaftaran terlihat seperti
 * tiga kali lipat dari dua.
 */
export function BarChart({ data, label }: { data: Bar[]; label: string }) {
    const max = Math.max(1, ...data.map((d) => d.count));

    if (data.length === 0) {
        return (
            <p className="py-8 text-center text-sm text-muted-foreground">
                Belum ada data.
            </p>
        );
    }

    return (
        <figure>
            <figcaption className="sr-only">{label}</figcaption>
            <div
                className="flex h-32 items-end gap-1"
                role="img"
                aria-label={`${label}. Tertinggi ${max}.`}
            >
                {data.map((bar) => (
                    <div
                        key={bar.label}
                        className="group flex h-full flex-1 flex-col justify-end"
                        title={`${bar.label}: ${bar.count}`}
                    >
                        <div
                            className="rounded-t bg-ds-blue-200 transition-colors group-hover:bg-ds-blue-500"
                            style={{
                                height: `${Math.max(2, (bar.count / max) * 100)}%`,
                            }}
                        />
                    </div>
                ))}
            </div>

            <div className="mt-2 flex gap-1 text-[10px] text-muted-foreground">
                {data.map((bar, i) => (
                    <span
                        key={bar.label}
                        className="flex-1 text-center tabular-nums"
                    >
                        {/* Hanya tiap hari ketiga, agar labelnya tidak bertumpuk. */}
                        {i % 3 === 0 ? bar.label : ''}
                    </span>
                ))}
            </div>
        </figure>
    );
}

interface Slice {
    label: string;
    count: number;
}

/** Tujuh warna, dipakai berputar bila irisannya lebih banyak. */
const DONUT_COLORS = [
    'text-ds-blue-500',
    'text-ds-mint-ink',
    'text-ds-violet-ink',
    'text-ds-amber-ink',
    'text-ds-blue-200',
    'text-ds-rose-ink',
    'text-ds-blue-700',
];

/**
 * Cincin proporsi.
 *
 * Digambar dengan satu lingkaran per irisan memakai `stroke-dasharray`,
 * cara yang sama dipakai cincin kemajuan di mana-mana — tanpa menghitung
 * jalur busur sama sekali.
 */
export function DonutChart({
    slices,
    label,
}: {
    slices: Slice[];
    label: string;
}) {
    const total = slices.reduce((sum, s) => sum + s.count, 0);

    if (total === 0) {
        return (
            <p className="py-8 text-center text-sm text-muted-foreground">
                Belum ada data.
            </p>
        );
    }

    const RADIUS = 42;
    const KELILING = 2 * Math.PI * RADIUS;
    let terpakai = 0;

    return (
        <div className="flex flex-wrap items-center gap-5">
            <svg
                viewBox="0 0 100 100"
                className="size-28 shrink-0 -rotate-90"
                role="img"
                aria-label={`${label}. Total ${total}.`}
            >
                {slices.map((slice, i) => {
                    const panjang = (slice.count / total) * KELILING;
                    const offset = terpakai;
                    terpakai += panjang;

                    return (
                        <circle
                            key={slice.label}
                            cx="50"
                            cy="50"
                            r={RADIUS}
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="14"
                            className={DONUT_COLORS[i % DONUT_COLORS.length]}
                            strokeDasharray={`${panjang} ${KELILING - panjang}`}
                            strokeDashoffset={-offset}
                        />
                    );
                })}
            </svg>

            <ul className="min-w-0 flex-1 space-y-1.5">
                {slices.map((slice, i) => (
                    <li
                        key={slice.label}
                        className="flex items-center gap-2 text-sm"
                    >
                        <span
                            className={`size-2.5 shrink-0 rounded-full bg-current ${
                                DONUT_COLORS[i % DONUT_COLORS.length]
                            }`}
                            aria-hidden
                        />
                        <span className="min-w-0 flex-1 truncate text-ds-ink-soft">
                            {slice.label}
                        </span>
                        <span className="font-semibold tabular-nums">
                            {slice.count}
                        </span>
                    </li>
                ))}
            </ul>
        </div>
    );
}

/**
 * Garis mungil tanpa sumbu, untuk kaki kartu ringkasan.
 *
 * Tidak pernah berdiri sendiri: angkanya ada tepat di atasnya, dan
 * garis ini hanya menjawab "naik atau turun" dalam sekali pandang.
 * Karena itu tanpa label, tanpa kisi, dan tanpa tooltip.
 */
export function Sparkline({
    data,
    label,
    className = 'text-ds-blue-500',
}: {
    data: number[];
    label: string;
    className?: string;
}) {
    /*
     * Deret yang seluruhnya nol tidak digambar.
     *
     * Garis lurus mendatar di kaki kartu terbaca sebagai grafik yang
     * gagal dirender, bukan sebagai "belum ada apa-apa" — dan angka nol
     * besar tepat di atasnya sudah mengatakan hal itu dengan jelas.
     */
    if (data.length < 2 || data.every((n) => n === 0)) {
        return null;
    }

    const max = Math.max(1, ...data);
    const langkah = 100 / (data.length - 1);

    const titik = data
        .map((nilai, i) => `${i * langkah},${28 - (nilai / max) * 24}`)
        .join(' ');

    return (
        <svg
            viewBox="0 0 100 30"
            preserveAspectRatio="none"
            className={`h-8 w-full ${className}`}
            role="img"
            aria-label={label}
        >
            <polyline
                points={titik}
                fill="none"
                stroke="currentColor"
                strokeWidth="2"
                strokeLinecap="round"
                strokeLinejoin="round"
                vectorEffect="non-scaling-stroke"
            />
        </svg>
    );
}
