import { Form, Head, Link } from '@inertiajs/react';
import { Flash } from '@/components/admin/flash';
import { TextField } from '@/components/admin/resource-field';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { dashboard } from '@/routes/affiliate';
import { update } from '@/routes/affiliate/bank';
import { surface, text } from '@/lib/theme';

interface Props {
    bank: {
        bank_name: string | null;
        bank_account_number: string | null;
        bank_account_holder: string | null;
        npwp: string | null;
    };
    taxRate: string;
}

export default function AffiliateBank({ bank, taxRate }: Props) {
    const memotong = Number.parseFloat(taxRate) > 0;

    return (
        <>
            <Head title="Rekening Afiliasi" />

            <div className="flex max-w-2xl flex-col gap-6 p-4">
                <Flash />

                <div>
                    <h1 className={`${text.pageTitle}`}>Rekening Pencairan</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Diisi sendiri oleh Anda, bukan oleh staf KITA. Komisi
                        ditransfer ke rekening yang berlaku pada hari pengajuan
                        — mengubahnya nanti tidak mengubah pengajuan yang sedang
                        diproses.
                    </p>
                </div>

                <Form {...update.form()} className="space-y-6">
                    {({ processing, errors }) => (
                        <>
                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <TextField
                                    name="bank_name"
                                    label="Nama bank"
                                    defaultValue={bank.bank_name}
                                    error={errors.bank_name}
                                    required
                                />
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <TextField
                                        name="bank_account_number"
                                        label="Nomor rekening"
                                        defaultValue={bank.bank_account_number}
                                        error={errors.bank_account_number}
                                        required
                                    />
                                    <TextField
                                        name="bank_account_holder"
                                        label="Atas nama"
                                        defaultValue={bank.bank_account_holder}
                                        error={errors.bank_account_holder}
                                        required
                                    />
                                </div>
                            </section>

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <TextField
                                    name="npwp"
                                    label="NPWP (opsional)"
                                    defaultValue={bank.npwp}
                                    error={errors.npwp}
                                />
                                <p className="text-xs text-muted-foreground">
                                    {memotong
                                        ? `Komisi dipotong PPh ${taxRate}% sebelum ditransfer. Nominal potongan tercantum pada tiap pencairan.`
                                        : 'Saat ini komisi dibayar penuh tanpa potongan pajak. NPWP disimpan untuk keperluan administrasi bila ketentuan berubah.'}
                                </p>
                            </section>

                            <div className="flex gap-3">
                                <Button type="submit" disabled={processing}>
                                    Simpan
                                </Button>
                                <Button type="button" variant="outline" asChild>
                                    <Link href={dashboard()}>Kembali</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

AffiliateBank.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Afiliasi', href: '/afiliasi' },
            { title: 'Rekening', href: '/afiliasi/rekening' },
        ]}
    >
        {page}
    </AppLayout>
);
