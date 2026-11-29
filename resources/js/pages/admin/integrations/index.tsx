import { Form, Head, router, usePage } from '@inertiajs/react';
import {
    CheckCircle2,
    Copy,
    ExternalLink,
    KeyRound,
    MailCheck,
    Plug,
    ShieldCheck,
    TrendingUp,
    Wallet,
} from 'lucide-react';
import { useState } from 'react';
import { StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { SelectField, TextField } from '@/components/admin/resource-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { test, update } from '@/routes/admin/integrations';
import { register, unregister } from '@/routes/admin/integrations/webhook';

interface Props {
    settings: Record<string, string>;
    secrets: Record<string, boolean>;
    webhookUrl: string;
    emailWebhookUrl: string;
    duitkuCallbackUrl: string;
    emailWebhookRegistered: boolean;
    docsUrl: string;
}

export default function Integrations({
    settings,
    secrets,
    webhookUrl,
    emailWebhookUrl,
    duitkuCallbackUrl,
    emailWebhookRegistered,
    docsUrl,
}: Props) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [copied, setCopied] = useState(false);

    const apiKeySet = secrets['integration.kirim.api_key'];
    const secretSet = secrets['integration.kirim.notif_webhook_secret'];
    const duitkuKeySet = secrets['integration.duitku.api_key'];

    const copyWebhook = async () => {
        try {
            await navigator.clipboard.writeText(webhookUrl);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            // Peramban dapat menolak akses papan klip; biarkan disalin manual.
        }
    };

    return (
        <>
            <Head title="Integrasi" />

            <div className={layout.page}>
                <Flash />

                {errors.webhook && (
                    <p className="rounded-md bg-rose-100 px-4 py-3 text-sm text-rose-800 dark:bg-rose-950 dark:text-rose-300">
                        {errors.webhook}
                    </p>
                )}

                {errors.test && (
                    <p className="rounded-md bg-rose-100 px-4 py-3 text-sm text-rose-800 dark:bg-rose-950 dark:text-rose-300">
                        {errors.test}
                    </p>
                )}

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className={text.pageTitle}>Integrasi</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            Email, invoice, dan notifikasi dorong dikirim lewat
                            kirim.id.
                        </p>
                    </div>
                    <a
                        href={docsUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="flex items-center gap-1.5 text-sm text-muted-foreground hover:underline"
                    >
                        Panduan kirim.id
                        <ExternalLink className="size-3.5" aria-hidden />
                    </a>
                </div>

                <div
                    className={`${surface.card} flex flex-wrap items-center gap-4 p-5`}
                >
                    <Plug
                        className="size-5 text-muted-foreground"
                        aria-hidden
                    />
                    <div className="min-w-0 flex-1">
                        <p className="text-sm font-semibold">Status koneksi</p>
                        <p className={text.muted}>
                            {apiKeySet
                                ? 'Kunci API tersimpan. Uji koneksi untuk memastikan masih berlaku.'
                                : 'Kunci API belum diisi — email dan notifikasi tidak dikirim.'}
                        </p>
                    </div>
                    <StatusBadge
                        label={apiKeySet ? 'Terkonfigurasi' : 'Belum diatur'}
                        tone={apiKeySet ? 'success' : 'warning'}
                    />
                    <Button
                        type="button"
                        variant="outline"
                        disabled={!apiKeySet}
                        onClick={() => router.post(test().url)}
                    >
                        Uji Koneksi
                    </Button>
                </div>

                <Form {...update.form()} className="space-y-6">
                    {({ processing, errors: formErrors }) => (
                        <>
                            <section
                                className={`${surface.card} space-y-4 p-5`}
                            >
                                <div className="flex items-center gap-2">
                                    <KeyRound
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                    <h2 className={text.sectionTitle}>
                                        Kunci API
                                    </h2>
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="api_key">
                                        Kunci API kirim.id
                                        {apiKeySet && (
                                            <span className="ml-2 inline-flex items-center gap-1 text-xs text-emerald-700 dark:text-emerald-400">
                                                <CheckCircle2
                                                    className="size-3"
                                                    aria-hidden
                                                />
                                                tersimpan
                                            </span>
                                        )}
                                    </Label>
                                    <Input
                                        id="api_key"
                                        name="integration[kirim][api_key]"
                                        type="password"
                                        autoComplete="off"
                                        placeholder={
                                            apiKeySet
                                                ? 'Biarkan kosong untuk mempertahankan kunci saat ini'
                                                : 'api_kirim…'
                                        }
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        Berformat <code>api_kirim</code> diikuti
                                        32 huruf atau angka. Dibuat di dashboard
                                        kirim.id → Pengaturan → API Key.
                                        Disimpan terenkripsi dan tidak pernah
                                        ditampilkan kembali.
                                    </p>
                                    {formErrors[
                                        'integration.kirim.api_key'
                                    ] && (
                                        <p className="text-xs text-rose-600">
                                            {
                                                formErrors[
                                                    'integration.kirim.api_key'
                                                ]
                                            }
                                        </p>
                                    )}
                                </div>
                            </section>

                            <section
                                className={`${surface.card} space-y-4 p-5`}
                            >
                                <h2 className={text.sectionTitle}>
                                    Pengiriman Email
                                </h2>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <TextField
                                        name="integration[kirim][sending_domain_id]"
                                        label="ID domain pengirim"
                                        type="number"
                                        defaultValue={
                                            settings[
                                                'integration.kirim.sending_domain_id'
                                            ]
                                        }
                                        error={
                                            formErrors[
                                                'integration.kirim.sending_domain_id'
                                            ]
                                        }
                                    />
                                    <TextField
                                        name="integration[kirim][from_email]"
                                        label="Email pengirim"
                                        type="email"
                                        defaultValue={
                                            settings[
                                                'integration.kirim.from_email'
                                            ]
                                        }
                                        error={
                                            formErrors[
                                                'integration.kirim.from_email'
                                            ]
                                        }
                                    />
                                    <TextField
                                        name="integration[kirim][from_name]"
                                        label="Nama pengirim"
                                        defaultValue={
                                            settings[
                                                'integration.kirim.from_name'
                                            ]
                                        }
                                        error={
                                            formErrors[
                                                'integration.kirim.from_name'
                                            ]
                                        }
                                    />
                                    <TextField
                                        name="integration[kirim][reply_to]"
                                        label="Email balasan"
                                        type="email"
                                        defaultValue={
                                            settings[
                                                'integration.kirim.reply_to'
                                            ]
                                        }
                                        error={
                                            formErrors[
                                                'integration.kirim.reply_to'
                                            ]
                                        }
                                    />
                                </div>

                                <p className="text-xs text-muted-foreground">
                                    ID domain diperoleh dari{' '}
                                    <code>GET /v1/domains</code> di kirim.id.
                                    Email pengirim harus memakai domain
                                    tersebut; subdomain ditolak.
                                </p>
                            </section>

                            <section
                                className={`${surface.card} space-y-4 p-5`}
                            >
                                <div className="flex flex-wrap items-center gap-2">
                                    <MailCheck
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                    <h2 className={text.sectionTitle}>
                                        Status Pengiriman Email
                                    </h2>
                                    <StatusBadge
                                        label={
                                            emailWebhookRegistered
                                                ? 'Terdaftar'
                                                : 'Belum terdaftar'
                                        }
                                        tone={
                                            emailWebhookRegistered
                                                ? 'success'
                                                : 'warning'
                                        }
                                    />
                                </div>

                                <p className={text.muted}>
                                    kirim.id memberi tahu aplikasi saat email
                                    terkirim, memantul, atau dilaporkan spam.
                                    Tanpa ini, email ke alamat yang keliru gagal
                                    diam-diam dan staf tidak pernah tahu.
                                </p>

                                <div className="rounded-lg border bg-muted/40 p-4">
                                    <p className={text.label}>
                                        URL webhook email
                                    </p>
                                    <code className="mt-1.5 block truncate text-sm">
                                        {emailWebhookUrl}
                                    </code>
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        Pendaftaran dilakukan dari sini, bukan
                                        dari dashboard kirim.id, karena
                                        secret-nya hanya ditampilkan sekali dan
                                        langsung disimpan terenkripsi oleh
                                        aplikasi.
                                    </p>
                                </div>

                                {emailWebhookRegistered ? (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() =>
                                            router.delete(unregister().url)
                                        }
                                    >
                                        Hapus Pendaftaran
                                    </Button>
                                ) : (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={!apiKeySet}
                                        onClick={() =>
                                            router.post(register().url)
                                        }
                                    >
                                        Daftarkan Webhook
                                    </Button>
                                )}
                            </section>

                            <section
                                className={`${surface.card} space-y-4 p-5`}
                            >
                                <div className="flex items-center gap-2">
                                    <ShieldCheck
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                    <h2 className={text.sectionTitle}>
                                        Notifikasi Dorong
                                    </h2>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <TextField
                                        name="integration[kirim][notif_site]"
                                        label="Kode situs"
                                        defaultValue={
                                            settings[
                                                'integration.kirim.notif_site'
                                            ]
                                        }
                                        error={
                                            formErrors[
                                                'integration.kirim.notif_site'
                                            ]
                                        }
                                    />
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="webhook_secret">
                                            Secret webhook
                                            {secretSet && (
                                                <span className="ml-2 inline-flex items-center gap-1 text-xs text-emerald-700 dark:text-emerald-400">
                                                    <CheckCircle2
                                                        className="size-3"
                                                        aria-hidden
                                                    />
                                                    tersimpan
                                                </span>
                                            )}
                                        </Label>
                                        <Input
                                            id="webhook_secret"
                                            name="integration[kirim][notif_webhook_secret]"
                                            type="password"
                                            autoComplete="off"
                                            placeholder={
                                                secretSet
                                                    ? 'Biarkan kosong untuk mempertahankan'
                                                    : 'Secret dari dashboard notifikasi'
                                            }
                                        />
                                    </div>
                                </div>

                                <div className="rounded-lg border bg-muted/40 p-4">
                                    <p className={text.label}>URL webhook</p>
                                    <div className="mt-1.5 flex items-center gap-2">
                                        <code className="min-w-0 flex-1 truncate text-sm">
                                            {webhookUrl}
                                        </code>
                                        <button
                                            type="button"
                                            onClick={copyWebhook}
                                            aria-label="Salin URL webhook"
                                            className="shrink-0 rounded-md p-1.5 text-muted-foreground hover:bg-background"
                                        >
                                            {copied ? (
                                                <CheckCircle2 className="size-4 text-emerald-600" />
                                            ) : (
                                                <Copy className="size-4" />
                                            )}
                                        </button>
                                    </div>
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        Daftarkan URL ini di kirim.id →
                                        Notifikasi → API Key &amp; Webhook.
                                        Permintaan diverifikasi dengan
                                        HMAC-SHA256 memakai secret di atas, dan
                                        ditolak bila tanda tangannya tidak
                                        cocok.
                                    </p>
                                </div>
                            </section>

                            <section
                                className={`${surface.card} space-y-4 p-5`}
                            >
                                <div className="flex items-center gap-2">
                                    <TrendingUp
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                    <h2 className={text.sectionTitle}>
                                        Pelacakan Konversi
                                    </h2>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <TextField
                                        name="integration[kirim][tracking_key]"
                                        label="Kode pelacakan"
                                        defaultValue={
                                            settings[
                                                'integration.kirim.tracking_key'
                                            ]
                                        }
                                        error={
                                            formErrors[
                                                'integration.kirim.tracking_key'
                                            ]
                                        }
                                    />
                                    <TextField
                                        name="integration[kirim][tracking_domain]"
                                        label="Domain (opsional)"
                                        defaultValue={
                                            settings[
                                                'integration.kirim.tracking_domain'
                                            ]
                                        }
                                        error={
                                            formErrors[
                                                'integration.kirim.tracking_domain'
                                            ]
                                        }
                                    />
                                </div>

                                <div className="rounded-lg border bg-muted/40 p-4">
                                    <p className="text-xs text-muted-foreground">
                                        Salin kode <code>kt_…</code> dari
                                        kirim.id &rarr; Pengaturan &rarr;
                                        Pelacakan Konversi, lalu tempel di sini.
                                        Aplikasi yang menyusun sendiri tag
                                        skripnya, jadi jangan menempelkan
                                        potongan <code>&lt;script&gt;</code>{' '}
                                        utuh. Isi kolom domain hanya bila situs
                                        dipakai lintas subdomain, misalnya{' '}
                                        <code>.academykita.co.id</code>.
                                    </p>
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        Yang terlacak adalah klik dari kampanye
                                        pemasaran yang Anda kirim lewat panel
                                        kirim.id. Email aplikasi ini —
                                        pendaftaran, tagihan, pengingat —
                                        dikirim sebagai transactional dan
                                        sengaja tidak dilacak. Pelunasan
                                        dilaporkan otomatis sebagai konversi,
                                        memakai nomor invoice sebagai penanda
                                        pesanan.
                                    </p>
                                </div>
                            </section>

                            <section
                                className={`${surface.card} space-y-4 p-5`}
                            >
                                <div className="flex items-center gap-2">
                                    <Wallet
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                    <h2 className={text.sectionTitle}>
                                        Pembayaran Online (Duitku)
                                    </h2>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <TextField
                                        name="integration[duitku][merchant_code]"
                                        label="Kode merchant"
                                        defaultValue={
                                            settings[
                                                'integration.duitku.merchant_code'
                                            ]
                                        }
                                        error={
                                            formErrors[
                                                'integration.duitku.merchant_code'
                                            ]
                                        }
                                    />
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="duitku_api_key">
                                            Kunci API
                                            {duitkuKeySet && (
                                                <span className="ml-2 inline-flex items-center gap-1 text-xs text-emerald-700 dark:text-emerald-400">
                                                    <CheckCircle2
                                                        className="size-3"
                                                        aria-hidden
                                                    />
                                                    tersimpan
                                                </span>
                                            )}
                                        </Label>
                                        <Input
                                            id="duitku_api_key"
                                            name="integration[duitku][api_key]"
                                            type="password"
                                            autoComplete="off"
                                            placeholder={
                                                duitkuKeySet
                                                    ? 'Biarkan kosong untuk mempertahankan'
                                                    : 'Kunci API dari dashboard Duitku'
                                            }
                                        />
                                    </div>
                                    <SelectField
                                        name="integration[duitku][sandbox]"
                                        label="Mode"
                                        defaultValue={
                                            settings[
                                                'integration.duitku.sandbox'
                                            ]
                                        }
                                        options={[
                                            {
                                                value: '1',
                                                label: 'Sandbox (uji coba)',
                                            },
                                            {
                                                value: '0',
                                                label: 'Produksi (uang sungguhan)',
                                            },
                                        ]}
                                        error={
                                            formErrors[
                                                'integration.duitku.sandbox'
                                            ]
                                        }
                                    />
                                </div>

                                <div className="rounded-lg border bg-muted/40 p-4">
                                    <p className={text.label}>URL callback</p>
                                    <code className="mt-1.5 block truncate text-sm">
                                        {duitkuCallbackUrl}
                                    </code>
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        URL ini dikirim bersama setiap
                                        permintaan pembayaran, jadi biasanya
                                        tidak perlu didaftarkan di dashboard
                                        Duitku. Callback diverifikasi dengan
                                        tanda tangan MD5 memakai kunci API di
                                        atas; yang tidak cocok ditolak dan tetap
                                        dicatat.
                                    </p>
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        Selama kode merchant dan kunci API belum
                                        diisi, peserta hanya melihat pilihan
                                        transfer manual.
                                    </p>
                                </div>
                            </section>

                            <Button type="submit" disabled={processing}>
                                Simpan Pengaturan
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

Integrations.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Integrasi', href: '/admin/integrasi' },
        ]}
    >
        {page}
    </AppLayout>
);
