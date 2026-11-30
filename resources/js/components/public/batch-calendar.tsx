import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useState } from 'react';
import { formatMonthYear, weekdayLabels } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { show } from '@/routes/batches';

export interface CalendarEntry {
    code: string;
    schemeName: string;
    seatsLeft: number;
    acceptsRegistration: boolean;
}

function toKey(date: Date): string {
    return [
        date.getFullYear(),
        String(date.getMonth() + 1).padStart(2, '0'),
        String(date.getDate()).padStart(2, '0'),
    ].join('-');
}

/**
 * Kalender bulanan jadwal batch.
 *
 * Minggu dimulai hari Senin mengikuti kebiasaan kalender kerja di Indonesia,
 * bukan Minggu seperti bawaan JavaScript.
 */
export function BatchCalendar({
    entries,
}: {
    entries: Record<string, CalendarEntry[]>;
}) {
    const { t } = useTranslation();
    const dayLabels = weekdayLabels();
    const today = new Date();
    const [cursor, setCursor] = useState(
        new Date(today.getFullYear(), today.getMonth(), 1),
    );

    const monthLabel = formatMonthYear(cursor);

    const firstOfMonth = new Date(cursor.getFullYear(), cursor.getMonth(), 1);
    // getDay(): 0 = Minggu. Digeser agar 0 = Senin.
    const leadingBlanks = (firstOfMonth.getDay() + 6) % 7;
    const daysInMonth = new Date(
        cursor.getFullYear(),
        cursor.getMonth() + 1,
        0,
    ).getDate();

    const cells: (Date | null)[] = [
        ...Array.from({ length: leadingBlanks }, () => null),
        ...Array.from(
            { length: daysInMonth },
            (_, index) =>
                new Date(cursor.getFullYear(), cursor.getMonth(), index + 1),
        ),
    ];

    /*
     * Pembaruan fungsional, bukan membaca `cursor` dari closure render.
     * Dua klik yang masuk dalam satu batch React sama-sama membaca nilai
     * lama, sehingga klik kedua menimpa yang pertama dan kalendernya maju
     * satu bulan padahal ditekan dua kali.
     */
    const shiftMonth = (offset: number) =>
        setCursor(
            (previous) =>
                new Date(
                    previous.getFullYear(),
                    previous.getMonth() + offset,
                    1,
                ),
        );

    const monthHasEntries = cells.some(
        (date) => date !== null && (entries[toKey(date)]?.length ?? 0) > 0,
    );

    return (
        <div className="rounded-xl border border-kita-navy-100 bg-white">
            <div className="flex items-center justify-between border-b border-kita-navy-100 px-4 py-3">
                <button
                    type="button"
                    onClick={() => shiftMonth(-1)}
                    aria-label={t('calendar.previous_month')}
                    className="rounded-md p-1.5 text-kita-navy-500 hover:bg-kita-navy-50"
                >
                    <ChevronLeft className="size-4" />
                </button>
                <p className="text-sm font-semibold text-kita-navy-900">
                    {monthLabel}
                </p>
                <button
                    type="button"
                    onClick={() => shiftMonth(1)}
                    aria-label={t('calendar.next_month')}
                    className="rounded-md p-1.5 text-kita-navy-500 hover:bg-kita-navy-50"
                >
                    <ChevronRight className="size-4" />
                </button>
            </div>

            <div className="grid grid-cols-7 border-b border-kita-navy-100 text-center">
                {dayLabels.map((label) => (
                    <div
                        key={label}
                        className="py-2 text-xs font-medium text-kita-navy-500"
                    >
                        {label}
                    </div>
                ))}
            </div>

            <div className="grid grid-cols-7">
                {cells.map((date, index) => {
                    if (date === null) {
                        return (
                            <div
                                key={`blank-${index}`}
                                className="min-h-24 border-r border-b border-kita-navy-100/60"
                            />
                        );
                    }

                    const dayEntries = entries[toKey(date)] ?? [];
                    const isToday = toKey(date) === toKey(today);

                    return (
                        <div
                            key={toKey(date)}
                            className="min-h-24 border-r border-b border-kita-navy-100/60 p-1.5"
                        >
                            <span
                                className={
                                    isToday
                                        ? 'inline-flex size-6 items-center justify-center rounded-full bg-kita-navy-900 text-xs font-semibold text-white'
                                        : 'text-xs text-kita-navy-500'
                                }
                            >
                                {date.getDate()}
                            </span>

                            <ul className="mt-1 space-y-1">
                                {dayEntries.map((entry) => (
                                    <li key={entry.code}>
                                        <Link
                                            href={show(entry.code)}
                                            title={`${entry.schemeName} — ${t('format.seats_left', { count: entry.seatsLeft })}`}
                                            className={
                                                entry.acceptsRegistration
                                                    ? 'block truncate rounded bg-kita-green-100 px-1.5 py-1 text-[11px] leading-tight text-kita-green-700 hover:bg-kita-green-300'
                                                    : 'block truncate rounded bg-kita-navy-50 px-1.5 py-1 text-[11px] leading-tight text-kita-navy-500'
                                            }
                                        >
                                            {entry.schemeName}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    );
                })}
            </div>

            {!monthHasEntries && (
                <p className="px-4 py-5 text-center text-sm text-kita-navy-500">
                    {t('calendar.empty', { month: monthLabel })}
                </p>
            )}
        </div>
    );
}
