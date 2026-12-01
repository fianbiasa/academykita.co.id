import { Form, Head } from '@inertiajs/react';
import {
    Building2,
    CheckCircle2,
    Clock,
    Copy,
    CreditCard,
    ExternalLink,
    FileText,
    Hash,
    Upload,
    User,
    Wallet,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { InfoPill } from '@/components/public/info-pill';
import { reportConversion } from '@/lib/conversion';
import { formatDate, formatRupiah } from '@/lib/format';
import { PAYMENT_TONE, REVIEW_TONE, layout, surface, text } from '@/lib/theme';
import * as proof from '@/routes/peserta/payments/proof';
import {
    channel as channelRoute,
    provider as providerRoute,
} from '@/routes/peserta/payments';

interface Proof {
    id: number;
    senderName: string;
    senderBank: string | null;
    transferredAt: string | null;
    amount: string | null;
    status: string;
    statusLabel: string;
    rejectionReason: string | null;
    url: string;
}

interface Props {
    payment: {
        invoiceNumber: string;
        totalAmount: string;
        status: string;
        statusLabel: string;
        providerLabel: string;
        expiresAt: string | null;
        paidAt: string | null;
        isExpired: boolean;
        invoiceUrl: string | null;
        proofs: Proof[];
    };
    instruction: {
        kind: string;
        details: Record<string, string>;
        redirectUrl: string | null;
        qrisPayload: string | null;
        note: string | null;
    };
    providers: { value: string; label: string; description: string }[];
    currentProvider: string;
    canChooseProvider: boolean;
    kanal: { value: string; label: string }[];
    kanalTerpilih: string | null;
}

/** Ikon per baris instruksi, dipetakan dari labelnya. */
const PILL_ICONS: Record<string, typeof Wallet> = {
    Bank: Building2,
    'Nomor Rekening': CreditCard,
    'Atas Nama': User,
    Nominal: Wallet,
    'Kode Invoice': Hash,
};

export default function PaymentShow({
    payment,
    instruction,
    providers,
    currentProvider,
    canChooseProvider,
    kanal,
    kanalTerpilih,
}: Props) {
    const [copied, setCopied] = useState<string | null>(null);
    const transferManual = currentProvider === 'manual';
    const [bukaFormulir, setBukaFormulir] = useState(payment.proofs.length > 0);
    const isPaid = payment.status === 'paid';
    const isManual = currentProvider === 'manual';
    /*
     * Bukti transfer hanya untuk transfer manual. Pembayaran lewat
     * gateway diakui sendiri oleh callback-nya; meminta buktinya hanya
     * membuat peserta mengira pembayarannya belum terhitung.
     */
    const canUpload = !isPaid && !payment.isExpired && isManual;

    // Tagihan yang sudah lunas dilaporkan sebagai konversi kirim.id.
    // Nomor invoice dipakai sebagai penanda pesanan, jadi membuka halaman
    // ini berulang kali tidak menambah angka penjualan.
    useEffect(() => {
        if (!isPaid) {
            return;
        }

        reportConversion({
            amount: Number(payment.totalAmount),
            orderId: payment.invoiceNumber,
        });
    }, [isPaid, payment.totalAmount, payment.invoiceNumber]);

    const copy = async (label: string, value: string) => {
        try {
            await navigator.clipboard.writeText(value);
            setCopied(label);
            setTimeout(() => setCopied(null), 2000);
        } catch {
            // Peramban dapat menolak akses papan klip; biarkan pengguna
            // menyalin manual daripada menampilkan error yang tidak membantu.
        }
    };

    return (
        <>
            <Head title={`Tagihan ${payment.invoiceNumber}`} />

            <div className={layout.page}>
                <Flash />

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p className={text.mono}>{payment.invoiceNumber}</p>
                        <h1 className={`mt-1 ${text.pageTitle}`}>
                            {formatRupiah(payment.totalAmount)}
                        </h1>
                        {payment.invoiceUrl && (
                            <a
                                href={payment.invoiceUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                                className={`mt-1.5 inline-flex items-center gap-1.5 ${text.muted} hover:underline`}
                            >
                                <FileText className="size-3.5" aria-hidden />
                                Lihat invoice resmi
                                <ExternalLink className="size-3" aria-hidden />
                            </a>
                        )}
                    </div>
                    <StatusBadge
                        label={payment.statusLabel}
                        tone={PAYMENT_TONE[payment.status]}
                    />
                </div>

                {isPaid && (
                    <p className="flex items-center gap-2 rounded-md bg-emerald-100 px-4 py-3 text-sm text-emerald-800">
                        <CheckCircle2 className="size-4" aria-hidden />
                        Pembayaran lunas pada {formatDate(payment.paidAt)}.
                    </p>
                )}

                {payment.isExpired && (
                    <p className="flex items-center gap-2 rounded-md bg-amber-100 px-4 py-3 text-sm text-amber-800">
                        <Clock className="size-4" aria-hidden />
                        Batas waktu pembayaran terlewat. Hubungi tim KITA untuk
                        penerbitan tagihan baru.
                    </p>
                )}

                {/*
                    Pil ringkas, bukan dua kartu sebesar panel instruksi.
                    Memilih cara bayar itu keputusan sekali klik; memberinya
                    ruang sebesar isi halaman membuat orang mengira ada
                    sesuatu yang harus dibaca lebih dulu.
                */}
                {canChooseProvider && (
                    <section className={`${surface.card} p-4`}>
                        <div className="flex flex-wrap items-center gap-3">
                            <span className={`${text.label} shrink-0`}>
                                Cara bayar
                            </span>
                            <div className="flex flex-wrap gap-2">
                                {providers.map((item) => {
                                    const dipilih =
                                        item.value === currentProvider;

                                    return (
                                        <Form
                                            key={item.value}
                                            {...providerRoute.form(
                                                payment.invoiceNumber,
                                            )}
                                        >
                                            {({ processing }) => (
                                                <>
                                                    <input
                                                        type="hidden"
                                                        name="provider"
                                                        value={item.value}
                                                    />
                                                    <button
                                                        type="submit"
                                                        disabled={
                                                            processing ||
                                                            dipilih
                                                        }
                                                        aria-pressed={dipilih}
                                                        title={item.description}
                                                        className={`inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-[13px] font-semibold transition-colors disabled:cursor-default ${
                                                            dipilih
                                                                ? 'border-ds-blue-500 bg-ds-blue-50 text-ds-blue-700'
                                                                : 'border-ds-line text-ds-ink-soft hover:border-ds-blue-200'
                                                        }`}
                                                    >
                                                        {dipilih && (
                                                            <CheckCircle2
                                                                className="size-3.5"
                                                                aria-hidden
                                                            />
                                                        )}
                                                        {item.label}
                                                    </button>
                                                </>
                                            )}
                                        </Form>
                                    );
                                })}
                            </div>
                        </div>
                    </section>
                )}

                {/*
                    Kanal dipilih di sini, bukan di halaman Duitku. Halaman
                    mereka menyodorkan seluruh kanal akun merchant — kartu
                    kredit, paylater, belasan virtual account bank yang tidak
                    dipakai siapa pun di sini — dan peserta diminta memilih
                    di antara nama yang tidak dikenalnya.
                */}
                {kanal.length > 0 && (
                    <section className={`${surface.card} p-5`}>
                        <h2 className={text.sectionTitle}>Pilih Metode</h2>
                        <p className={`mt-1 ${text.muted}`}>
                            Anda langsung diarahkan ke metode yang dipilih.
                        </p>

                        <div className="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            {kanal.map((item) => {
                                const dipilih = item.value === kanalTerpilih;

                                return (
                                    <Form
                                        key={item.value}
                                        {...channelRoute.form(
                                            payment.invoiceNumber,
                                        )}
                                    >
                                        {({ processing }) => (
                                            <>
                                                <input
                                                    type="hidden"
                                                    name="kanal"
                                                    value={item.value}
                                                />
                                                <button
                                                    type="submit"
                                                    disabled={
                                                        processing || dipilih
                                                    }
                                                    aria-pressed={dipilih}
                                                    className={`w-full rounded-xl border px-3 py-2.5 text-left text-[13px] font-semibold transition-colors disabled:cursor-default ${
                                                        dipilih
                                                            ? 'border-ds-blue-500 bg-ds-blue-50 text-ds-blue-700'
                                                            : 'border-ds-line text-ds-ink-soft hover:border-ds-blue-200'
                                                    }`}
                                                >
                                                    {item.label}
                                                </button>
                                            </>
                                        )}
                                    </Form>
                                );
                            })}
                        </div>
                    </section>
                )}

                <div
                    className={`grid gap-6 ${transferManual ? 'lg:grid-cols-2' : ''}`}
                >
                    {!isPaid && (
                        <section className="rounded-2xl bg-kita-navy-900 p-6">
                            <h2 className="text-sm font-bold tracking-wide text-white uppercase">
                                Instruksi Pembayaran
                            </h2>

                            <div className="mt-5 space-y-3">
                                {Object.entries(instruction.details).map(
                                    ([label, value]) => (
                                        <div
                                            key={label}
                                            className="flex items-center gap-2"
                                        >
                                            <div className="min-w-0 flex-1">
                                                <InfoPill
                                                    icon={
                                                        PILL_ICONS[label] ??
                                                        Wallet
                                                    }
                                                    label={label}
                                                    value={value}
                                                />
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    copy(label, value)
                                                }
                                                aria-label={`Salin ${label}`}
                                                className="shrink-0 rounded-full p-2 text-white/70 hover:bg-white/10 hover:text-white"
                                            >
                                                {copied === label ? (
                                                    <CheckCircle2 className="size-4 text-kita-green-500" />
                                                ) : (
                                                    <Copy className="size-4" />
                                                )}
                                            </button>
                                        </div>
                                    ),
                                )}
                            </div>

                            {/*
                                Sebelumnya redirectUrl tidak pernah dirender
                                sama sekali, sehingga tagihan gateway berakhir
                                di halaman tanpa satu pun cara membayarnya.
                            */}
                            {instruction.redirectUrl && (
                                <Button
                                    asChild
                                    className="mt-5 w-full bg-kita-green-500 font-bold text-kita-navy-950 hover:bg-kita-green-hover"
                                >
                                    <a
                                        href={instruction.redirectUrl}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Bayar Sekarang
                                        <ExternalLink
                                            className="size-4"
                                            aria-hidden
                                        />
                                    </a>
                                </Button>
                            )}

                            {instruction.note && (
                                <p className="mt-5 border-t border-white/15 pt-4 text-xs text-kita-navy-100">
                                    {instruction.note}
                                </p>
                            )}

                            {payment.expiresAt && (
                                <p className="mt-2 text-xs text-kita-green-300">
                                    Batas pembayaran:{' '}
                                    {formatDate(payment.expiresAt)}
                                </p>
                            )}
                        </section>
                    )}

                    {/*
                        Bukti transfer hanya untuk transfer manual.
                        Pembayaran online diakui seketika oleh gateway —
                        keterangannya sendiri berbunyi "tanpa unggah
                        bukti" — jadi menampilkan formulir ini di sana
                        hanya membuat peserta mengira masih ada satu
                        langkah lagi yang harus ia kerjakan.
                    */}
                    {transferManual && (
                        <section className={`${surface.card} p-5`}>
                            <h2 className={text.sectionTitle}>
                                Bukti Transfer
                            </h2>

                            {payment.proofs.length > 0 ? (
                                <ul className="mt-4 divide-y rounded-lg border">
                                    {payment.proofs.map((item) => (
                                        <li
                                            key={item.id}
                                            className="flex flex-wrap items-center gap-3 px-4 py-3"
                                        >
                                            <div className="min-w-0 flex-1">
                                                <p className="text-sm font-medium">
                                                    {item.senderName}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {[
                                                        item.senderBank,
                                                        item.transferredAt
                                                            ? formatDate(
                                                                  item.transferredAt,
                                                              )
                                                            : null,
                                                        item.amount
                                                            ? formatRupiah(
                                                                  item.amount,
                                                              )
                                                            : null,
                                                    ]
                                                        .filter(Boolean)
                                                        .join(' · ')}
                                                </p>
                                                {item.rejectionReason && (
                                                    <p className="mt-1 text-xs text-rose-600">
                                                        {item.rejectionReason}
                                                    </p>
                                                )}
                                            </div>
                                            <StatusBadge
                                                label={item.statusLabel}
                                                tone={REVIEW_TONE[item.status]}
                                            />
                                            <a
                                                href={item.url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                aria-label="Buka bukti transfer"
                                                className="text-muted-foreground hover:text-foreground"
                                            >
                                                <ExternalLink className="size-4" />
                                            </a>
                                        </li>
                                    ))}
                                </ul>
                            ) : (
                                <p className={`mt-3 ${text.muted}`}>
                                    Belum ada bukti transfer yang diunggah.
                                </p>
                            )}

                            {/*
                                Formulirnya disembunyikan sampai peserta
                                menyatakan sudah transfer. Enam kolom
                                yang terbuka lebar sebelum ia menyentuh
                                m-banking membuat halaman ini terlihat
                                seperti pekerjaan rumah, padahal langkah
                                berikutnya cuma menyalin nomor rekening.
                                Yang sudah pernah mengunggah tetap
                                melihatnya terbuka — ia jelas sedang
                                mengulang, bukan baru mulai.
                            */}
                            {canUpload && !bukaFormulir && (
                                <button
                                    type="button"
                                    onClick={() => setBukaFormulir(true)}
                                    className="mt-5 w-full rounded-xl border border-dashed border-ds-line py-3 text-sm font-semibold text-ds-blue-600 transition-colors hover:border-ds-blue-200 hover:bg-ds-blue-50"
                                >
                                    Saya sudah transfer — unggah bukti
                                </button>
                            )}

                            {canUpload && bukaFormulir && (
                                <Form
                                    {...proof.store.form(payment.invoiceNumber)}
                                    resetOnSuccess
                                    className="mt-5 space-y-4 border-t pt-5"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <div className={layout.formGrid}>
                                                <div className="grid gap-1.5">
                                                    <Label htmlFor="sender_name">
                                                        Nama pengirim
                                                    </Label>
                                                    <Input
                                                        id="sender_name"
                                                        name="sender_name"
                                                        required
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.sender_name
                                                        }
                                                    />
                                                </div>
                                                <div className="grid gap-1.5">
                                                    <Label htmlFor="sender_bank">
                                                        Bank pengirim
                                                    </Label>
                                                    <Input
                                                        id="sender_bank"
                                                        name="sender_bank"
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.sender_bank
                                                        }
                                                    />
                                                </div>
                                            </div>

                                            <div className={layout.formGrid}>
                                                <div className="grid gap-1.5">
                                                    <Label htmlFor="transferred_at">
                                                        Waktu transfer
                                                    </Label>
                                                    <Input
                                                        id="transferred_at"
                                                        name="transferred_at"
                                                        type="datetime-local"
                                                    />
                                                    <InputError
                                                        message={
                                                            errors.transferred_at
                                                        }
                                                    />
                                                </div>
                                                <div className="grid gap-1.5">
                                                    <Label htmlFor="amount">
                                                        Nominal ditransfer
                                                    </Label>
                                                    <Input
                                                        id="amount"
                                                        name="amount"
                                                        type="number"
                                                        min={0}
                                                    />
                                                    <InputError
                                                        message={errors.amount}
                                                    />
                                                </div>
                                            </div>

                                            <div className="grid gap-1.5">
                                                <Label htmlFor="file">
                                                    Berkas bukti
                                                </Label>
                                                <Input
                                                    id="file"
                                                    name="file"
                                                    type="file"
                                                    accept="image/jpeg,image/png,application/pdf"
                                                    required
                                                />
                                                <p className="text-xs text-muted-foreground">
                                                    JPG, PNG, atau PDF. Maksimal
                                                    3 MB.
                                                </p>
                                                <InputError
                                                    message={errors.file}
                                                />
                                            </div>

                                            <Button
                                                type="submit"
                                                disabled={processing}
                                            >
                                                <Upload
                                                    className="size-4"
                                                    aria-hidden
                                                />
                                                Kirim Bukti Transfer
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            )}
                        </section>
                    )}
                </div>
            </div>
        </>
    );
}

PaymentShow.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/peserta' },
            { title: 'Pembayaran', href: '/peserta/pembayaran' },
        ]}
    >
        {page}
    </AppLayout>
);
