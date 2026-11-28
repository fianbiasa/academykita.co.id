import { Head, router } from '@inertiajs/react';
import { BatchCard } from '@/components/public/batch-card';
import { EmptyState } from '@/components/public/empty-state';
import { Pagination } from '@/components/public/pagination';
import { Label } from '@/components/ui/label';
import PublicLayout from '@/layouts/public-layout';
import { index } from '@/routes/batches';
import type { BatchCard as BatchCardData, Paginated } from '@/types/public';

interface Props {
    batches: Paginated<BatchCardData>;
    fields: { name: string; slug: string }[];
    filters: { bidang?: string; metode?: string; bulan?: string };
}

export default function BatchIndex({ batches, fields, filters }: Props) {
    const apply = (key: string, value: string) => {
        router.get(
            index().url,
            { ...filters, [key]: value || undefined, page: undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const months = Array.from({ length: 6 }).map((_, offset) => {
        const date = new Date();
        date.setDate(1);
        date.setMonth(date.getMonth() + offset);

        return {
            value: `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`,
            label: new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' }).format(date),
        };
    });

    return (
        <>
            <Head title="Jadwal Pelatihan" />

            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">Jadwal Pelatihan</h1>
                    <p className="mt-2 max-w-2xl text-sm text-kita-navy-100">
                        Seluruh batch yang dibuka. Kuota terbatas dan pendaftaran ditutup beberapa
                        hari sebelum pelaksanaan.
                    </p>
                </div>
            </div>

            <div className="mx-auto max-w-6xl px-4 py-10">
                <div className="grid gap-4 rounded-xl border border-kita-navy-100 bg-white p-5 md:grid-cols-3">
                    <Select
                        id="bidang"
                        label="Bidang"
                        value={filters.bidang ?? ''}
                        onChange={(value) => apply('bidang', value)}
                        options={[
                            { value: '', label: 'Semua bidang' },
                            ...fields.map((f) => ({ value: f.slug, label: f.name })),
                        ]}
                    />
                    <Select
                        id="metode"
                        label="Metode"
                        value={filters.metode ?? ''}
                        onChange={(value) => apply('metode', value)}
                        options={[
                            { value: '', label: 'Semua metode' },
                            { value: 'offline', label: 'Tatap muka' },
                            { value: 'online', label: 'Daring' },
                            { value: 'hybrid', label: 'Hibrida' },
                        ]}
                    />
                    <Select
                        id="bulan"
                        label="Bulan"
                        value={filters.bulan ?? ''}
                        onChange={(value) => apply('bulan', value)}
                        options={[{ value: '', label: 'Semua bulan' }, ...months]}
                    />
                </div>

                <p className="mt-6 text-sm text-kita-navy-500">
                    {batches.total} jadwal ditemukan
                </p>

                {batches.data.length > 0 ? (
                    <div className="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {batches.data.map((batch) => (
                            <BatchCard key={batch.code} batch={batch} />
                        ))}
                    </div>
                ) : (
                    <div className="mt-5">
                        <EmptyState
                            title="Belum ada jadwal pada filter ini"
                            description="Coba pilih bulan atau bidang lain. Anda juga dapat mengajukan jadwal khusus untuk tim perusahaan."
                        />
                    </div>
                )}

                <Pagination meta={batches} />
            </div>
        </>
    );
}

function Select({
    id,
    label,
    value,
    onChange,
    options,
}: {
    id: string;
    label: string;
    value: string;
    onChange: (value: string) => void;
    options: { value: string; label: string }[];
}) {
    return (
        <div>
            <Label htmlFor={id} className="text-xs text-kita-navy-500">
                {label}
            </Label>
            <select
                id={id}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className="mt-1.5 h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs"
            >
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
        </div>
    );
}

BatchIndex.layout = (page: React.ReactNode) => <PublicLayout>{page}</PublicLayout>;
