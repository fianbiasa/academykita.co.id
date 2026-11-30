import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/public/empty-state';
import { Pagination } from '@/components/public/pagination';
import { SchemeCard } from '@/components/public/scheme-card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PublicLayout from '@/layouts/public-layout';
import { useTranslation } from '@/lib/i18n';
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
    /**
     * Datang dari basis data, bukan daftar tetap di berkas ini. Lembaga
     * sertifikasi dikelola staf lewat panel admin, jadi yang baru harus
     * langsung muncul di penyaring tanpa menunggu rilis.
     */
    bodies: { value: string; label: string }[];
    filters: Filters;
}

/*
 * Pilihan penyaring dibangun di dalam komponen, bukan sebagai konstanta
 * tingkat modul: labelnya datang dari kamus, dan konstanta modul hanya
 * dihitung sekali — ia akan membeku di bahasa halaman pertama.
 */
export default function SchemeIndex({
    schemes,
    fields,
    bodies,
    filters,
}: Props) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(filters.cari ?? '');

    const deliveryModes = [
        { value: '', label: t('schemes.all_modes') },
        { value: 'offline', label: t('enums.delivery_mode.offline') },
        { value: 'online', label: t('enums.delivery_mode.online') },
        { value: 'hybrid', label: t('enums.delivery_mode.hybrid') },
    ];

    const sorts = [
        { value: '', label: t('schemes.sort_relevant') },
        { value: 'nama', label: t('schemes.sort_name') },
        { value: 'harga', label: t('schemes.sort_price') },
        { value: 'terbaru', label: t('schemes.sort_newest') },
    ];

    const applyFilter = (key: keyof Filters, value: string) => {
        router.get(
            index().url,
            { ...filters, [key]: value || undefined, page: undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <>
            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        {t('schemes.heading')}
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm text-kita-navy-100">
                        {t('schemes.lead')}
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
                            {t('schemes.search_label')}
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
                                placeholder={t('schemes.search_placeholder')}
                                className="pl-9"
                            />
                        </div>
                    </div>

                    <FilterSelect
                        id="bidang"
                        label={t('schemes.filter_field')}
                        value={filters.bidang ?? ''}
                        onChange={(value) => applyFilter('bidang', value)}
                        options={[
                            { value: '', label: t('schemes.all_fields') },
                            ...fields.map((f) => ({
                                value: f.slug,
                                label: f.name,
                            })),
                        ]}
                    />

                    <FilterSelect
                        id="lembaga"
                        label={t('schemes.filter_body')}
                        value={filters.lembaga ?? ''}
                        onChange={(value) => applyFilter('lembaga', value)}
                        options={[
                            { value: '', label: t('schemes.all_bodies') },
                            ...bodies,
                        ]}
                    />

                    <FilterSelect
                        id="urut"
                        label={t('schemes.filter_sort')}
                        value={filters.urut ?? ''}
                        onChange={(value) => applyFilter('urut', value)}
                        options={sorts}
                    />

                    <div className="md:col-span-5">
                        <FilterSelect
                            id="metode"
                            label={t('schemes.filter_mode')}
                            value={filters.metode ?? ''}
                            onChange={(value) => applyFilter('metode', value)}
                            options={deliveryModes}
                        />
                    </div>
                </form>

                <p className="mt-6 text-sm text-kita-navy-500">
                    {t('schemes.showing', {
                        from: schemes.from ?? 0,
                        to: schemes.to ?? 0,
                        total: schemes.total,
                    })}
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
                            title={t('schemes.empty_title')}
                            description={t('schemes.empty_description')}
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
