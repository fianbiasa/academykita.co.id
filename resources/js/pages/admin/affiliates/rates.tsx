import { Form, Head, Link } from '@inertiajs/react';
import { Flash } from '@/components/admin/flash';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { index } from '@/routes/admin/affiliates';
import { store } from '@/routes/admin/affiliates/rates';
import { layout, surface, text } from '@/lib/theme';
import { Input } from '@/components/ui/input';

interface SchemeRate {
    id: number;
    code: string;
    name: string;
    rate: string | null;
}

export default function AffiliateRates({
    schemes,
    defaultRate,
}: {
    schemes: SchemeRate[];
    defaultRate: string;
}) {
    return (
        <>
            <Head title="Tarif Komisi" />

            <div className={`${layout.page}`}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={`${text.pageTitle}`}>
                            Tarif Komisi per Skema
                        </h1>
                        <p className={`mt-1 ${text.muted}`}>
                            Berlaku untuk semua afiliat. Skema tanpa tarif
                            sendiri mengikuti tarif bawaan {defaultRate}% dari
                            Pengaturan Sistem.
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={index()}>Kembali ke Afiliasi</Link>
                    </Button>
                </div>

                <div className="rounded-xl border bg-amber-50 p-4 text-sm text-amber-900">
                    Urutan tarif, yang paling khusus menang: tarif afiliat untuk
                    satu skema → tarif khusus afiliat → tarif skema di halaman
                    ini → tarif bawaan sistem. Mengubah tarif di sini{' '}
                    <strong>tidak</strong> mengubah komisi yang sudah tercatat —
                    nominalnya disalin saat komisinya lahir.
                </div>

                <div className={`overflow-x-auto ${surface.card}`}>
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="px-4 py-3 font-medium">Kode</th>
                                <th className="px-4 py-3 font-medium">Skema</th>
                                <th className="px-4 py-3 font-medium">
                                    Tarif (%)
                                </th>
                                <th className="px-4 py-3" />
                            </tr>
                        </thead>
                        <tbody>
                            {schemes.map((scheme) => (
                                <tr key={scheme.id} className="border-t">
                                    <td className="px-4 py-2 font-mono text-xs">
                                        {scheme.code}
                                    </td>
                                    <td className="px-4 py-2">{scheme.name}</td>
                                    <td colSpan={2} className="px-4 py-2">
                                        <Form
                                            {...store.form()}
                                            className="flex items-center gap-2"
                                        >
                                            {({ processing }) => (
                                                <>
                                                    <input
                                                        type="hidden"
                                                        name="scheme_id"
                                                        value={scheme.id}
                                                    />
                                                    <Input
                                                        name="rate"
                                                        type="number"
                                                        min={0}
                                                        max={100}
                                                        step="0.01"
                                                        defaultValue={
                                                            scheme.rate ?? ''
                                                        }
                                                        placeholder={`${defaultRate} (bawaan)`}
                                                        className="w-32"
                                                    />
                                                    <Button
                                                        type="submit"
                                                        variant="outline"
                                                        disabled={processing}
                                                    >
                                                        Simpan
                                                    </Button>
                                                </>
                                            )}
                                        </Form>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

AffiliateRates.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Afiliasi', href: '/admin/afiliasi' },
            { title: 'Tarif Komisi', href: '/admin/afiliasi/tarif' },
        ]}
    >
        {page}
    </AppLayout>
);
