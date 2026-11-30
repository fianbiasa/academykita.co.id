import { type LucideIcon } from 'lucide-react';

interface StatCardProps {
    icon: LucideIcon;
    value: string;
    label: string;
    tint?: 'green' | 'navy' | 'rose' | 'sky';
    className?: string;
}

/**
 * Kartu statistik mengambang di atas area hero.
 *
 * Latar putih dengan bayangan, ikon dalam lingkaran berwarna — agar tetap
 * terbaca di atas blok navy di belakangnya.
 */
export function StatCard({
    icon: Icon,
    value,
    label,
    tint = 'green',
    className,
}: StatCardProps) {
    const tints = {
        green: 'bg-kita-green-100 text-kita-green-700',
        navy: 'bg-kita-navy-100 text-kita-navy-700',
        rose: 'bg-tint-rose text-rose-600',
        sky: 'bg-tint-sky text-sky-600',
    };

    return (
        <div
            className={`flex items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-lg shadow-kita-navy-950/10 ${className ?? ''}`}
        >
            <span
                className={`flex size-10 shrink-0 items-center justify-center rounded-full ${tints[tint]}`}
            >
                <Icon className="size-5" aria-hidden />
            </span>
            <div>
                <p className="text-base leading-tight font-extrabold text-kita-navy-900">
                    {value}
                </p>
                <p className="text-xs text-kita-navy-500">{label}</p>
            </div>
        </div>
    );
}

interface HeroStatProps {
    icon: LucideIcon;
    value: string;
    label: string;
}

/**
 * Statistik inline di dalam hero, memakai ikon bergaris tanpa kartu.
 */
export function HeroStat({ icon: Icon, value, label }: HeroStatProps) {
    /*
     * Struktur <dl> punya aturan yang ketat: anak langsungnya hanya boleh
     * <dt>, <dd>, atau SATU <div> pembungkus yang isinya pun hanya dt dan
     * dd. Ikon tidak boleh ikut masuk ke pembungkus itu, dan dua lapis
     * div membuatnya tidak sah — pembaca layar kehilangan hubungan antara
     * angka dan artinya.
     *
     * Karena itu ikonnya diletakkan DI DALAM <dd>, bersama angkanya, dan
     * <dt> diberi padding kiri selebar ikon agar tetap sejajar seperti
     * semula. flex-col-reverse menjaga angka tampil di atas keterangan
     * sementara urutan DOM-nya tetap dt lalu dd.
     */
    return (
        <div className="flex flex-col-reverse">
            <dt className="pl-[2.375rem] text-xs text-kita-navy-100">
                {label}
            </dt>
            <dd className="flex items-center gap-2.5 text-lg leading-tight font-extrabold text-white">
                <Icon
                    className="size-7 shrink-0 text-kita-green-500"
                    aria-hidden
                />
                {value}
            </dd>
        </div>
    );
}
