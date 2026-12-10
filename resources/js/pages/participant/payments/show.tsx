import { Form, Head } from '@inertiajs/react';
import {
    CheckCircle2,
    Clock,
    Copy,
    ExternalLink,
    FileText,
    Upload,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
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
        /**
         * QR siap tampil, digambar di server sebagai data URI.
         *
         * Null bila tagihannya bukan QRIS, atau QR-nya gagal digambar —
         * halaman tetap lengkap tanpanya, karena nominal, kode bayar, dan
         * tautan halaman pembayaran gateway tetap ada.
         */
        qrisImage: string | null;
        note: string | null;
    };
    providers: { value: string; label: string; description: string }[];
    currentProvider: string;
    canChooseProvider: boolean;
    kanal: { value: string; label: string; logo: string | null; fee: number }[];
    kanalTerpilih: string | null;
}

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

                        {/*
                            Baris berlogo, bukan tombol berisi kode bank.
                            "BC" dan "M2" tidak berarti apa-apa bagi
                            peserta; logo BCA dan Mandiri dikenali tanpa
                            dibaca. Logonya dihosting Duitku, jadi daftar
                            kanal dan gambarnya tidak pernah berbeda versi.
                        */}
                        <div className="mt-4 grid gap-2">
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
                                                    className={`flex w-full items-center gap-3 rounded-xl border px-3 py-2.5 text-left transition-colors disabled:cursor-default ${
                                                        dipilih
                                                            ? 'border-ds-blue-500 bg-ds-blue-50'
                                                            : 'border-ds-line hover:border-ds-blue-200'
                                                    }`}
                                                >
                                                    {item.logo ? (
                                                        <img
                                                            src={item.logo}
                                                            alt=""
                                                            className="h-6 w-12 shrink-0 object-contain"
                                                        />
                                                    ) : (
                                                        <span className="h-6 w-12 shrink-0" />
                                                    )}

                                                    <span className="min-w-0 flex-1">
                                                        <span className="block truncate text-[13px] font-semibold text-ds-ink">
                                                            {item.label}
                                                        </span>
                                                        {item.fee > 0 && (
                                                            <span className="block text-[11px] text-ds-ink-faint">
                                                                Biaya layanan{' '}
                                                                {formatRupiah(
                                                                    item.fee,
                                                                )}
                                                            </span>
                                                        )}
                                                    </span>

                                                    {dipilih && (
                                                        <CheckCircle2
                                                            className="size-4 shrink-0 text-ds-blue-600"
                                                            aria-hidden
                                                        />
                                                    )}
                                                </button>
                                            </>
                                        )}
                                    </Form>
                                );
                            })}
                        </div>
                    </section>
                )}

                {/*
                    Lebarnya dibatasi. Direntangkan selebar layar, kartu
                    berisi lima baris pendek berubah menjadi bidang
                    kosong yang jauh lebih besar daripada isinya — dan
                    tugas menyalin nomor rekening tampak lebih rumit
                    daripada nyatanya.
                */}
                <div
                    className={`grid max-w-5xl items-start gap-5 ${transferManual ? 'lg:grid-cols-2' : 'max-w-xl'}`}
                >
                    {!isPaid && (
                        <section className={`${surface.card} overflow-hidden`}>
                            <div className="border-b border-ds-line px-4 py-3">
                                <h2 className={text.sectionTitle}>
                                    {transferManual
                                        ? 'Transfer ke rekening berikut'
                                        : 'Instruksi pembayaran'}
                                </h2>
                            </div>

                            {/*
                                Baris ramping berlabel kecil, bukan pil
                                setinggi dua baris di atas blok navy. Yang
                                dibutuhkan peserta di sini cuma menyalin
                                nomor rekening dan nominalnya; memberi
                                tugas itu seperempat halaman membuatnya
                                tampak jauh lebih rumit daripada nyatanya.
                            */}
                            {/*
                                QR lebih dulu, sebelum rincian nominalnya.
                                Peserta yang membuka halaman ini sudah
                                memegang ponselnya dan tinggal memindai;
                                menaruhnya di bawah daftar label berarti ia
                                harus menggulir untuk menemukan satu-satunya
                                hal yang perlu ia lakukan.
                            */}
                            {instruction.qrisImage && (
                                <div className="flex flex-col items-center gap-2 px-4 pt-4">
                                    <img
                                        src={instruction.qrisImage}
                                        alt="Kode QRIS untuk pembayaran ini"
                                        className="size-56 rounded-xl border border-ds-line bg-white p-2"
                                        width={224}
                                        height={224}
                                    />
                                    <p className="text-center text-xs text-ds-ink-faint">
                                        Pindai dengan GoPay, OVO, DANA,
                                        ShopeePay, atau m-banking apa pun.
                                    </p>
                                </div>
                            )}

                            <dl className="divide-y divide-ds-line">
                                {Object.entries(instruction.details).map(
                                    ([label, value]) => (
                                        <div
                                            key={label}
                                            className="flex items-center gap-3 px-4 py-2.5"
                                        >
                                            <dt className="w-24 shrink-0 text-[10px] font-semibold tracking-wide text-ds-ink-faint uppercase">
                                                {label}
                                            </dt>
                                            <dd className="min-w-0 flex-1 text-[13px] font-semibold text-ds-ink">
                                                {value}
                                            </dd>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    copy(label, value)
                                                }
                                                aria-label={`Salin ${label}`}
                                                className="shrink-0 rounded-lg p-1.5 text-ds-ink-faint transition-colors hover:bg-ds-blue-50 hover:text-ds-blue-600"
                                            >
                                                {copied === label ? (
                                                    <CheckCircle2 className="size-4 text-emerald-600" />
                                                ) : (
                                                    <Copy className="size-4" />
                                                )}
                                            </button>
                                        </div>
                                    ),
                                )}
                            </dl>

                            {/*
                                Sebelumnya redirectUrl tidak pernah dirender
                                sama sekali, sehingga tagihan gateway berakhir
                                di halaman tanpa satu pun cara membayarnya.
                            */}
                            {instruction.redirectUrl && (
                                <div className="px-4 pt-3">
                                    <Button
                                        asChild
                                        className="w-full"
                                        /*
                                            Pada QRIS, QR-nya sudah ada di
                                            halaman ini — tautannya hanya
                                            jalan cadangan bagi peserta yang
                                            tidak bisa memindai dari layar
                                            yang sama, jadi tidak pantas
                                            menjadi tombol utama.
                                        */
                                        variant={
                                            instruction.qrisImage
                                                ? 'outline'
                                                : 'default'
                                        }
                                    >
                                        <a
                                            href={instruction.redirectUrl}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            {instruction.qrisImage
                                                ? 'Buka Halaman Pembayaran'
                                                : 'Bayar Sekarang'}
                                            <ExternalLink
                                                className="size-4"
                                                aria-hidden
                                            />
                                        </a>
                                    </Button>
                                </div>
                            )}

                            <div className="space-y-1 px-4 py-3">
                                {instruction.note && (
                                    <p className={text.muted}>
                                        {instruction.note}
                                    </p>
                                )}

                                {payment.expiresAt && (
                                    <p className="text-xs font-medium text-amber-700">
                                        Batas pembayaran:{' '}
                                        {formatDate(payment.expiresAt)}
                                    </p>
                                )}
                            </div>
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
