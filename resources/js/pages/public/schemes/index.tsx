import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/public/empty-state';
import { Pagination } from '@/components/public/pagination';
import { SchemeCard } from '@/components/public/scheme-card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PublicLayout from '@/layouts/public-layout';
import { index } from '@/routes/schemes';
import type { Paginated, SchemeCard as SchemeCardData } from '@/types/public';

interface Filters {
    bidang?: string;
    metode?: string;
    lembaga?: string;
    cari?: string;
    urut?: string;
}

interface Props {
    schemes: Paginated<SchemeCardData>;
    fields: { name: string; slug: string }[];
    filters: Filters;
}

const DELIVERY_MODES = [
    { value: '', label: 'Semua metode' },
    { value: 'offline', label: 'Tatap muka' },
    { value: 'online', label: 'Daring' },
    { value: 'hybrid', label: 'Hibrida' },
];

const BODIES = [
    { value: '', label: 'Semua lembaga' },
    { value: 'bnsp', label: 'BNSP' },
    { value: 'kemnaker', label: 'Kemnaker RI' },
    { value: 'migas', label: 'Migas' },
    { value: 'internal', label: 'Sertifikat KITA' },
];

const SORTS = [
    { value: '', label: 'Paling relevan' },
    { value: 'nama', label: 'Nama A–Z' },
    { value: 'harga', label: 'Harga terendah' },
    { value: 'terbaru', label: 'Terbaru' },
];

export default function SchemeIndex({ schemes, fields, filters }: Props) {
    const [search, setSearch] = useState(filters.cari ?? '');

    const applyFilter = (key: keyof Filters, value: string) => {
        router.get(
            index().url,
            { ...filters, [key]: value || undefined, page: undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Program Pelatihan & Sertifikasi" />

            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        Program Pelatihan
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm text-kita-navy-100">
                        Skema pelatihan dan sertifikasi kompetensi yang
                        diselenggarakan KITA. Seluruhnya berbasis praktik dan
                        diakhiri uji kompetensi.
                    </p>
                </div>
            </div>

            <div className="mx-auto max-w-6xl px-4 py-10">
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        applyFilter('cari', search);
                    }}
                    className="grid gap-4 rounded-xl border border-kita-navy-100 bg-white p-5 md:grid-cols-5"
                >
                    <div className="md:col-span-2">
                        <Label
                            htmlFor="cari"
                            className="text-xs text-kita-navy-500"
                        >
                            Cari program
                        </Label>
                        <div className="relative mt-1.5">
                            <Search
                                className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-kita-navy-300"
                                aria-hidden
                            />
                            <Input
                                id="cari"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Nama atau kode skema"
                                className="pl-9"
                            />
                        </div>
                    </div>

                    <FilterSelect
                        id="bidang"
                        label="Bidang"
                        value={filters.bidang ?? ''}
                        onChange={(value) => applyFilter('bidang', value)}
                        options={[
                            { value: '', label: 'Semua bidang' },
                            ...fields.map((f) => ({
                                value: f.slug,
                                label: f.name,
                            })),
                        ]}
                    />

                    <FilterSelect
                        id="lembaga"
                        label="Lembaga sertifikasi"
                        value={filters.lembaga ?? ''}
                        onChange={(value) => applyFilter('lembaga', value)}
                        options={BODIES}
                    />

                    <FilterSelect
                        id="urut"
                        label="Urutkan"
                        value={filters.urut ?? ''}
                        onChange={(value) => applyFilter('urut', value)}
                        options={SORTS}
                    />

                    <div className="md:col-span-5">
                        <FilterSelect
                            id="metode"
                            label="Metode pelaksanaan"
                            value={filters.metode ?? ''}
                            onChange={(value) => applyFilter('metode', value)}
                            options={DELIVERY_MODES}
                        />
                    </div>
                </form>

                <p className="mt-6 text-sm text-kita-navy-500">
                    Menampilkan {schemes.from ?? 0}–{schemes.to ?? 0} dari{' '}
                    {schemes.total} program
                </p>

                {schemes.data.length > 0 ? (
                    <div className="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {schemes.data.map((scheme) => (
                            <SchemeCard key={scheme.code} scheme={scheme} />
                        ))}
                    </div>
                ) : (
                    <div className="mt-5">
                        <EmptyState
                            title="Program tidak ditemukan"
                            description="Coba ubah kata kunci atau hapus sebagian filter yang aktif."
                        />
                    </div>
                )}

                <Pagination meta={schemes} />
            </div>
        </>
    );
}

function FilterSelect({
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

SchemeIndex.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
