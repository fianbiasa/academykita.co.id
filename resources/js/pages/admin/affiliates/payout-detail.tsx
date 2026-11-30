import { Form, Head, Link } from '@inertiajs/react';
import { mediaUrl } from '@/lib/media';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import {
    index as payoutsIndex,
    update,
} from '@/routes/admin/affiliates/payouts';
import { layout, surface, text } from '@/lib/theme';

interface Commission {
    id: number;
    amount: string;
    baseAmount: string;
    rate: string;
    item: string | null;
}

interface Payout {
    id: number;
    reference: string;
    affiliateName: string | null;
    affiliateCode: string | null;
    grossAmount: string;
    taxAmount: string;
    netAmount: string;
    status: string;
    statusLabel: string;
    bankName: string | null;
    bankAccountNumber: string | null;
    bankAccountHolder: string | null;
    requestedAt: string | null;
    processedAt: string | null;
    proofPath: string | null;
    notes: string | null;
    commissions: Commission[];
}

export default function PayoutDetail({
    payout,
    canProcess,
}: {
    payout: Payout;
    canProcess: boolean;
}) {
    const open = payout.status === 'requested' || payout.status === 'approved';

    return (
        <>
            <Head title={`Pencairan ${payout.reference}`} />

            <div className={`${layout.page}`}>
                <Flash />

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className={`font-mono ${text.pageTitle}`}>
                            {payout.reference}
                        </h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {payout.affiliateName} · {payout.affiliateCode} ·
                            diajukan {payout.requestedAt?.slice(0, 16)}
                        </p>
                    </div>
                    <div className="flex items-center gap-3">
                        <StatusBadge
                            label={payout.statusLabel}
                            tone={
                                payout.status === 'paid'
                                    ? 'success'
                                    : payout.status === 'rejected'
                                      ? 'danger'
                                      : 'warning'
                            }
                        />
                        <Button variant="outline" asChild>
                            <Link href={payoutsIndex()}>Kembali</Link>
                        </Button>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <div className={`${surface.card} p-4`}>
                        <p className="text-xs text-muted-foreground">Bruto</p>
                        <p className="mt-1 text-lg font-semibold">
                            {formatRupiah(payout.grossAmount)}
                        </p>
                    </div>
                    <div className={`${surface.card} p-4`}>
                        <p className="text-xs text-muted-foreground">
                            Potongan PPh
                        </p>
                        <p className="mt-1 text-lg font-semibold">
                            {formatRupiah(payout.taxAmount)}
                        </p>
                    </div>
                    <div className="rounded-xl border border-kita-green-500 p-4">
                        <p className="text-xs text-muted-foreground">
                            Ditransfer
                        </p>
                        <p className="mt-1 text-lg font-semibold text-kita-green-700">
                            {formatRupiah(payout.netAmount)}
                        </p>
                    </div>
                </div>

                <section className={`${surface.card} p-5`}>
                    <h2 className="text-sm font-semibold">Rekening tujuan</h2>
                    <p className="mt-2 text-xs text-muted-foreground">
                        Disalin saat pengajuan dibuat, bukan dibaca dari profil
                        afiliat hari ini. Transfer harus ke rekening ini.
                    </p>
                    <dl className="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                        <div>
                            <dt className="text-xs text-muted-foreground">
                                Bank
                            </dt>
                            <dd className="font-medium">{payout.bankName}</dd>
                        </div>
                        <div>
                            <dt className="text-xs text-muted-foreground">
                                Nomor rekening
                            </dt>
                            <dd className="font-mono font-medium">
                                {payout.bankAccountNumber}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-xs text-muted-foreground">
                                Atas nama
                            </dt>
                            <dd className="font-medium">
                                {payout.bankAccountHolder}
                            </dd>
                        </div>
                    </dl>
                </section>

                <section className={`space-y-3 ${surface.card} p-5`}>
                    <h2 className="text-sm font-semibold">
                        Komisi di dalam pencairan ini
                    </h2>
                    <DataTable
                        rows={payout.commissions}
                        rowKey={(row) => row.id}
                        empty="Tidak ada komisi terikat."
                        columns={[
                            {
                                header: 'Item',
                                cell: (row) => row.item ?? 'Transaksi',
                            },
                            {
                                header: 'Dasar',
                                cell: (row) => formatRupiah(row.baseAmount),
                            },
                            { header: 'Tarif', cell: (row) => `${row.rate}%` },
                            {
                                header: 'Komisi',
                                className: 'text-right',
                                cell: (row) => formatRupiah(row.amount),
                            },
                        ]}
                    />
                </section>

                {payout.proofPath && (
                    <section className={`${surface.card} p-5`}>
                        <h2 className="text-sm font-semibold">
                            Bukti transfer
                        </h2>
                        <img
                            src={mediaUrl(payout.proofPath) ?? ''}
                            alt="Bukti transfer"
                            width={480}
                            height={640}
                            loading="lazy"
                            className="mt-3 max-w-sm rounded-lg border"
                        />
                    </section>
                )}

                {canProcess && open && (
                    <Form
                        {...update.form(payout.reference)}
                        className={`space-y-4 ${surface.card} p-5`}
                    >
                        {({ processing, errors }) => (
                            <>
                                <h2 className="text-sm font-semibold">
                                    Proses pencairan
                                </h2>

                                {errors.status && (
                                    <p className="rounded-md bg-rose-100 px-4 py-3 text-sm text-rose-800">
                                        {errors.status}
                                    </p>
                                )}

                                <div className="grid gap-1.5">
                                    <Label htmlFor="proof">
                                        Bukti transfer
                                    </Label>
                                    <Input
                                        id="proof"
                                        name="proof"
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        Wajib saat menandai sudah ditransfer.
                                        JPG, PNG, atau WebP. Maksimal 3 MB.
                                    </p>
                                    <InputError message={errors.proof} />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="notes">Catatan</Label>
                                    <Input
                                        id="notes"
                                        name="notes"
                                        defaultValue={payout.notes ?? ''}
                                        placeholder="Nomor referensi transfer, alasan penolakan, dll."
                                    />
                                    <InputError message={errors.notes} />
                                </div>

                                <div className="flex flex-wrap gap-3">
                                    <Button
                                        type="submit"
                                        name="status"
                                        value="paid"
                                        disabled={processing}
                                    >
                                        Tandai Sudah Ditransfer
                                    </Button>
                                    <Button
                                        type="submit"
                                        name="status"
                                        value="approved"
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        Setujui
                                    </Button>
                                    <Button
                                        type="submit"
                                        name="status"
                                        value="rejected"
                                        variant="destructive"
                                        disabled={processing}
                                    >
                                        Tolak
                                    </Button>
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    Menolak melepas komisi di dalamnya kembali
                                    menjadi saldo siap cair afiliat — uangnya
                                    tidak hilang.
                                </p>
                            </>
                        )}
                    </Form>
                )}
            </div>
        </>
    );
}

PayoutDetail.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Afiliasi', href: '/admin/afiliasi' },
            { title: 'Pencairan', href: '/admin/afiliasi/pencairan' },
        ]}
    >
        {page}
    </AppLayout>
);
