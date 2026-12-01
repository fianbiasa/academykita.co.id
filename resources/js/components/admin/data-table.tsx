import { type ReactNode } from 'react';
import { surface, type Tone } from '@/lib/theme';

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
            <div
                className={`${surface.card} border-dashed px-6 py-12 text-center text-[13px] text-ds-ink-faint`}
            >
                {empty}
            </div>
        );
    }

    return (
        <div className={`${surface.card} overflow-hidden`}>
            {/*
                Layar sempit tidak mendapat tabel.

                Tabel yang digeser ke samping menyembunyikan kolom paling
                kanan — dan di seluruh halaman daftar di sini, kolom
                paling kanan justru berisi tindakan: Ubah, Hapus, Lihat.
                Yang tampak di ponsel hanyalah data yang tidak dapat
                diapa-apakan, tanpa petunjuk bahwa ada yang tersembunyi.

                Maka tiap baris dilipat menjadi kartu label-nilai. Isinya
                sama persis; yang berubah hanya arah bacanya.
            */}
            <ul className="divide-y divide-ds-line md:hidden">
                {rows.map((row) => (
                    <li key={rowKey(row)} className="grid gap-2.5 px-4 py-4">
                        {columns.map((column) => (
                            <div
                                key={column.header}
                                className="flex items-start justify-between gap-3 text-[13px]"
                            >
                                <span className="shrink-0 pt-0.5 text-[11px] font-semibold tracking-wide text-ds-ink-faint uppercase">
                                    {column.header}
                                </span>
                                <span className="min-w-0 text-right text-ds-ink">
                                    {column.cell(row)}
                                </span>
                            </div>
                        ))}
                    </li>
                ))}
            </ul>

            <div className="hidden overflow-x-auto md:block">
                <table className="w-full text-[13px]">
                    <thead className="bg-ds-canvas">
                        <tr>
                            {columns.map((column) => (
                                <th
                                    key={column.header}
                                    scope="col"
                                    className={`px-5 py-3.5 text-left text-[11px] font-semibold tracking-wide text-ds-ink-faint uppercase ${column.className ?? ''}`}
                                >
                                    {column.header}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-ds-line">
                        {rows.map((row) => (
                            <tr
                                key={rowKey(row)}
                                className="transition-colors hover:bg-ds-blue-50/60"
                            >
                                {columns.map((column) => (
                                    <td
                                        key={column.header}
                                        className={`px-5 py-4 text-ds-ink ${column.className ?? ''}`}
                                    >
                                        {column.cell(row)}
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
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
        neutral: 'bg-ds-canvas text-ds-ink-soft',
        info: 'bg-ds-blue-50 text-ds-blue-600',
        success: 'bg-ds-mint text-ds-mint-ink',
        warning: 'bg-ds-amber text-ds-amber-ink',
        danger: 'bg-ds-rose text-ds-rose-ink',
    };

    return (
        <span
            className={`inline-block rounded-md px-2 py-0.5 text-[11px] font-semibold whitespace-nowrap ${tones[tone]}`}
        >
            {label}
        </span>
    );
}

/**
 * Tautan tindakan di dalam baris tabel.
 *
 * Teks telanjang bergaris bawah terbaca sebagai tautan artikel, bukan
 * sebagai tombol — dan di kolom paling kanan sebuah tabel, yang
 * dibutuhkan adalah sasaran yang jelas batasnya. Dibungkus di sini
 * supaya tiga puluh satu halaman daftar tidak masing-masing menebak
 * bentuknya sendiri.
 */
export function RowAction({
    children,
    tone = 'default',
    ...props
}: React.ComponentProps<'button'> & { tone?: 'default' | 'danger' }) {
    return (
        <button
            {...props}
            className={`rounded-lg px-2.5 py-1.5 text-[13px] font-medium transition-colors ${
                tone === 'danger'
                    ? 'text-ds-rose-ink hover:bg-ds-rose'
                    : 'text-ds-blue-600 hover:bg-ds-blue-50'
            } ${props.className ?? ''}`}
        >
            {children}
        </button>
    );
}

/** Kembaran RowAction untuk tautan, bukan tombol. */
export function RowActionLink({
    tone = 'default',
    className = '',
    ...props
}: React.ComponentProps<'a'> & { tone?: 'default' | 'danger' }) {
    return (
        <a
            {...props}
            className={`rounded-lg px-2.5 py-1.5 text-[13px] font-medium transition-colors ${
                tone === 'danger'
                    ? 'text-ds-rose-ink hover:bg-ds-rose'
                    : 'text-ds-blue-600 hover:bg-ds-blue-50'
            } ${className}`}
        />
    );
}
