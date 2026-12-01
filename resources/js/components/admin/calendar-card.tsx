import { useState } from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { surface, text } from '@/lib/theme';

const HARI = ['M', 'S', 'S', 'R', 'K', 'J', 'S'];

/**
 * Kalender bulanan ringkas untuk lajur kanan.
 *
 * Bukan alat penjadwalan: tidak ada tanggal yang bisa diklik dan tidak
 * ada yang berubah ketika ditekan. Tugasnya satu — memperlihatkan di
 * hari mana bulan ini ada acara atau batch dimulai, supaya staf tahu
 * pekan mana yang padat tanpa membuka menu Jadwal.
 */
export function CalendarCard({ tanggalSibuk }: { tanggalSibuk: string[] }) {
    const hariIni = new Date();
    const [geser, setGeser] = useState(0);

    const acuan = new Date(
        hariIni.getFullYear(),
        hariIni.getMonth() + geser,
        1,
    );

    const tahun = acuan.getFullYear();
    const bulan = acuan.getMonth();

    const jumlahHari = new Date(tahun, bulan + 1, 0).getDate();
    const mulaiDari = new Date(tahun, bulan, 1).getDay();

    const sibuk = new Set(tanggalSibuk);

    const iso = (d: number): string =>
        `${tahun}-${String(bulan + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;

    const isHariIni = (d: number): boolean =>
        geser === 0 &&
        d === hariIni.getDate() &&
        bulan === hariIni.getMonth() &&
        tahun === hariIni.getFullYear();

    return (
        <section className={`${surface.card} p-5`}>
            <div className="flex items-center justify-between gap-2">
                <h2 className={text.sectionTitle}>Kalender</h2>
                <div className="flex items-center gap-1">
                    <button
                        type="button"
                        onClick={() => setGeser((g) => g - 1)}
                        aria-label="Bulan sebelumnya"
                        className="grid size-7 place-items-center rounded-lg text-ds-ink-faint hover:bg-ds-canvas hover:text-ds-ink"
                    >
                        <ChevronLeft className="size-4" aria-hidden />
                    </button>
                    <span className="min-w-[7.5rem] text-center text-[13px] font-semibold text-ds-ink">
                        {acuan.toLocaleDateString('id-ID', {
                            month: 'long',
                            year: 'numeric',
                        })}
                    </span>
                    <button
                        type="button"
                        onClick={() => setGeser((g) => g + 1)}
                        aria-label="Bulan berikutnya"
                        className="grid size-7 place-items-center rounded-lg text-ds-ink-faint hover:bg-ds-canvas hover:text-ds-ink"
                    >
                        <ChevronRight className="size-4" aria-hidden />
                    </button>
                </div>
            </div>

            <div className="mt-4 grid grid-cols-7 gap-y-1 text-center">
                {HARI.map((h, i) => (
                    <span
                        key={i}
                        className="text-[11px] font-semibold text-ds-ink-faint"
                    >
                        {h}
                    </span>
                ))}

                {Array.from({ length: mulaiDari }, (_, i) => (
                    <span key={`kosong-${i}`} />
                ))}

                {Array.from({ length: jumlahHari }, (_, i) => {
                    const tanggal = i + 1;
                    const ada = sibuk.has(iso(tanggal));

                    return (
                        <span
                            key={tanggal}
                            className="relative grid h-8 place-items-center"
                        >
                            <span
                                className={`grid size-7 place-items-center rounded-full text-[13px] tabular-nums ${
                                    isHariIni(tanggal)
                                        ? 'bg-ds-blue-500 font-bold text-white'
                                        : 'text-ds-ink-soft'
                                }`}
                            >
                                {tanggal}
                            </span>
                            {ada && !isHariIni(tanggal) && (
                                <span
                                    className="absolute bottom-0.5 size-1 rounded-full bg-ds-blue-500"
                                    aria-hidden
                                />
                            )}
                        </span>
                    );
                })}
            </div>

            <p className="mt-3 flex items-center gap-1.5 border-t border-ds-line pt-3 text-[11px] text-ds-ink-faint">
                <span
                    className="size-1.5 rounded-full bg-ds-blue-500"
                    aria-hidden
                />
                Ada acara atau batch dimulai
            </p>
        </section>
    );
}
