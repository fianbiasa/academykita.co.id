import { type ReactNode } from 'react';

interface SectionHeadingProps {
    /** Bagian judul yang tetap gelap. */
    title: string;
    /** Kata yang disorot dengan warna hijau merek. */
    accent?: string;
    subtitle?: string;
    align?: 'center' | 'left';
    tone?: 'dark' | 'light';
    action?: ReactNode;
}

/**
 * Judul bagian: dua warna, dengan garis pendek hijau di bawahnya.
 *
 * Pola ini berulang di hampir setiap bagian halaman publik, jadi dijadikan
 * satu komponen agar jarak dan bobotnya seragam.
 */
export function SectionHeading({
    title,
    accent,
    subtitle,
    align = 'center',
    tone = 'dark',
    action,
}: SectionHeadingProps) {
    const centered = align === 'center';
    const dark = tone === 'dark';

    return (
        <div
            className={
                centered
                    ? 'flex flex-col items-center text-center'
                    : 'flex flex-wrap items-end justify-between gap-4'
            }
        >
            <div className={centered ? 'flex flex-col items-center' : ''}>
                <h2
                    className={`text-2xl font-extrabold tracking-tight md:text-3xl ${
                        dark ? 'text-kita-navy-900' : 'text-white'
                    }`}
                >
                    {title}
                    {accent && (
                        <span className="text-kita-green-600"> {accent}</span>
                    )}
                </h2>

                {subtitle && (
                    <p
                        className={`mt-2 max-w-2xl text-sm ${
                            dark ? 'text-kita-navy-500' : 'text-kita-navy-100'
                        }`}
                    >
                        {subtitle}
                    </p>
                )}

                <span
                    aria-hidden
                    className={`mt-4 block h-1 w-12 rounded-full bg-kita-green-500 ${
                        centered ? '' : 'mt-3'
                    }`}
                />
            </div>

            {action}
        </div>
    );
}
