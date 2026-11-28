import { type ReactNode } from 'react';
import type { Tone } from '@/lib/theme';

export interface Column<T> {
    header: string;
    cell: (row: T) => ReactNode;
    className?: string;
}

export function DataTable<T>({
    columns,
    rows,
    rowKey,
    empty,
}: {
    columns: Column<T>[];
    rows: T[];
    rowKey: (row: T) => string | number;
    empty: string;
}) {
    if (rows.length === 0) {
        return (
            <div className="rounded-xl border border-dashed px-6 py-12 text-center text-sm text-muted-foreground">
                {empty}
            </div>
        );
    }

    return (
        <div className="overflow-x-auto rounded-xl border">
            <table className="w-full text-sm">
                <thead className="bg-muted/50">
                    <tr>
                        {columns.map((column) => (
                            <th
                                key={column.header}
                                scope="col"
                                className={`px-4 py-3 text-left font-medium text-muted-foreground ${column.className ?? ''}`}
                            >
                                {column.header}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {rows.map((row) => (
                        <tr key={rowKey(row)} className="hover:bg-muted/30">
                            {columns.map((column) => (
                                <td
                                    key={column.header}
                                    className={`px-4 py-3 ${column.className ?? ''}`}
                                >
                                    {column.cell(row)}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

export function StatusBadge({
    label,
    tone = 'neutral',
}: {
    label: string;
    tone?: Tone;
}) {
    const tones: Record<Tone, string> = {
        neutral: 'bg-muted text-muted-foreground',
        info: 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-300',
        success:
            'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
        warning:
            'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
        danger: 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300',
    };

    return (
        <span
            className={`inline-block rounded-full px-2.5 py-0.5 text-xs font-medium ${tones[tone]}`}
        >
            {label}
        </span>
    );
}
