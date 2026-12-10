import { Deferred, Form, Head, router, usePage } from '@inertiajs/react';
import {
    MessageCircle,
    CheckCircle2,
    Copy,
    ExternalLink,
    KeyRound,
    MailCheck,
    Plug,
    QrCode,
    ShieldCheck,
    TrendingUp,
    Wallet,
} from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import { StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { SelectField, TextField } from '@/components/admin/resource-field';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { formatRupiah } from '@/lib/format';
import { layout, surface, text } from '@/lib/theme';
import { test, testWhatsapp, update } from '@/routes/admin/integrations';
import { channels as duitkuChannels } from '@/routes/admin/duitku';
import { health as qrisHealth } from '@/routes/admin/qris';
import { register, unregister } from '@/routes/admin/integrations/webhook';
import { Input } from '@/components/ui/input';
import { hapus } from '@/lib/kirim';

const DOMAIN_FIELD = 'integration[kirim][sending_domain_id]';
const DOMAIN_KEY = 'integration.kirim.sending_domain_id';

interface SendingDomain {
    id: number;
    domain: string;
    status: string;
    isReady: boolean;
}

interface DomainFieldProps {
    defaultValue: string;
    error?: string;
}

/**
 * Daftar domain belum sampai. Rangka berdenyut lebih jujur daripada kolom
 * kosong, yang terbaca seperti"tidak ada domain".
 */
function SendingDomainSkeleton() {
    return (
        <div className="grid gap-1.5">
            <Label>Domain pengirim</Label>
            <div className="h-9 animate-pulse rounded-md bg-muted" />
            <p className="text-xs text-muted-foreground">
                Mengambil daftar domain dari kirim.id…
            </p>
        </div>
    );
}

/**
 * Jalan mundur: kunci API belum terisi, dicabut, atau kirim.id sedang tidak
 * dapat dihubungi. Kolom angka tetap disediakan agar Owner yang sudah tahu
 * ID-nya tidak terkunci hanya karena daftarnya gagal dimuat.
 */
function SendingDomainManual({ defaultValue, error }: DomainFieldProps) {
    return (
        <TextField
            name={DOMAIN_FIELD}
            label="ID domain pengirim"
            type="number"
            defaultValue={defaultValue}
            error={error}
        />
    );
}

function SendingDomainPicker({ defaultValue, error }: DomainFieldProps) {
    const { sendingDomains } = usePage<{
        sendingDomains?: SendingDomain[];
    }>().props;

    if (!sendingDomains || sendingDomains.length === 0) {
        return (
            <SendingDomainManual defaultValue={defaultValue} error={error} />
        );
    }

    return (
        <SelectField
            name={DOMAIN_FIELD}
            label="Domain pengirim"
            defaultValue={defaultValue}
            placeholder="Pilih domain"
            options={sendingDomains.map((domain) => ({
                value: domain.id,
                // Status selain"active" tidak didokumentasikan kirim.id,
                // jadi nilainya ditampilkan apa adanya daripada dipetakan
                // ke istilah karangan yang bisa menyesatkan.
                label: `${domain.domain} — ${domain.isReady ? 'aktif' : domain.status}`,
            }))}
            error={error}
        />
    );
}

interface Props {
    settings: Record<string, string>;
    secrets: Record<string, boolean>;
    webhookUrl: string;
    emailWebhookUrl: string;
    duitkuCallbackUrl: string;
    duitkuChannels: string[];
    qrisCallbackUrl: string;
    sendingDomains?: SendingDomain[];
    pushServiceWorkerInstalled: boolean;
    pushServiceWorkerUrl: string;
    emailWebhookRegistered: boolean;
    docsUrl: string;
}

/**
 * Memilih metode pembayaran Duitku yang ditawarkan kepada peserta.
 *
 * Daftarnya dibaca atas permintaan, bukan saat halaman dibuka: satu
 * panggilan ke Duitku bisa lambat, dan pemilik yang hanya ingin mengubah
 * alamat email tidak perlu menunggunya.
 *
 * Kosong berarti peserta diarahkan ke halaman Duitku dan memilih di sana
 * — perilaku sebelum pengaturan ini ada.
 */
interface KanalDuitku {
    value: string;
    label: string;
    /** URL logo di server Duitku; null bila daftarnya belum dimuat. */
    logo: string | null;
    /** Biaya layanan kanal ini, dalam rupiah. */
    fee: number;
}

function PilihKanalDuitku({
    terpilih,
    terpasang,
}: {
    terpilih: string[];
    terpasang: boolean;
}) {
    const [tersedia, setTersedia] = useState<KanalDuitku[] | null>(null);
    const [memuat, setMemuat] = useState(false);
    const [galat, setGalat] = useState<string | null>(null);

    /*
     * Kanal yang logonya gagal dimuat.
     *
     * Bukan kemungkinan teoretis: akun ini punya satu kanal yang
     * `paymentImage`-nya hanya berisi nama foldernya saja, tanpa nama
     * berkas. Tanpa penjagaan ini yang tergambar adalah ikon gambar
     * rusak — lebih buruk daripada kode kanal yang hendak digantikan.
     */
    const [logoGagal, setLogoGagal] = useState<Record<string, true>>({});

    const muat = useCallback(async () => {
        setMemuat(true);
        setGalat(null);

        try {
            const res = await fetch(duitkuChannels().url, {
                headers: { Accept: 'application/json' },
            });

            if (!res.ok) {
                throw new Error(String(res.status));
            }

            const data = await res.json();
            setTersedia(data.channels ?? []);
        } catch {
            setGalat(
                'Gagal membaca daftar dari Duitku. Pastikan kode merchant dan kunci API sudah tersimpan.',
            );
        } finally {
            setMemuat(false);
        }
    }, []);

    /*
     * Daftarnya dimuat sendiri saat halaman terbuka, selama kredensial
     * Duitku memang sudah tersimpan.
     *
     * Semula menunggu tombol ditekan, dengan alasan satu panggilan ke
     * Duitku bisa lambat. Yang luput: sebelum ditekan, yang tampak
     * hanyalah kode kanal yang tersimpan — "I1", "M2", "NQ" — tanpa
     * nama maupun logo. Pemilik membaca halamannya, tidak mengerti bank
     * mana yang sedang dicentang, dan tidak punya alasan menduga bahwa
     * menekan tombol itulah yang memunculkan namanya.
     *
     * Panggilannya tidak menahan apa pun: halamannya sudah tergambar
     * lebih dulu, dan daftarnya menyusul di tempatnya sendiri.
     */
    useEffect(() => {
        if (terpasang) {
            void muat();
        }
    }, [terpasang, muat]);

    // Yang sudah dipilih tetap tampil walau daftarnya belum dimuat,
    // sehingga menyimpan perubahan lain tidak menghapus pilihan ini.
    const daftar: KanalDuitku[] =
        tersedia ??
        terpilih.map((kode) => ({
            value: kode,
            label: kode,
            logo: null,
            fee: 0,
        }));

    return (
        <div className={`${surface.inset} p-4`}>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p className={text.label}>Metode pembayaran ditawarkan</p>
                    <p className={`mt-1 ${text.muted}`}>
                        Kosongkan untuk memakai halaman pilihan milik Duitku.
                    </p>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    onClick={muat}
                    disabled={memuat}
                >
                    {memuat
                        ? 'Memuat…'
                        : tersedia === null
                          ? 'Muat dari Duitku'
                          : 'Muat ulang'}
                </Button>
            </div>

            {galat && <p className="mt-3 text-sm text-rose-600">{galat}</p>}

            {daftar.length > 0 && (
                <div className="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    {daftar.map((kanal) => (
                        <label
                            key={kanal.value}
                            className="flex items-center gap-2.5 rounded-lg border border-ds-line px-3 py-2 text-[13px] has-checked:border-ds-blue-500 has-checked:bg-ds-blue-50"
                        >
                            <input
                                type="checkbox"
                                name="integration[duitku][channels][]"
                                value={kanal.value}
                                defaultChecked={terpilih.includes(kanal.value)}
                                className="size-4 shrink-0 accent-ds-blue-600"
                            />

                            {/*
                                Logonya dihosting Duitku, tidak disalin ke
                                sini: kanalnya berganti sendiri dari waktu
                                ke waktu, dan salinan yang usang justru
                                memasang logo bank yang sudah tidak
                                dilayani. Yang gagal dimuat jatuh kembali
                                ke kodenya, bukan ke ikon rusak.
                            */}
                            {kanal.logo === null || logoGagal[kanal.value] ? (
                                <span className="grid h-6 w-11 shrink-0 place-items-center rounded bg-ds-canvas font-mono text-[10px] text-ds-ink-faint">
                                    {kanal.value}
                                </span>
                            ) : (
                                <img
                                    src={kanal.logo}
                                    alt=""
                                    aria-hidden
                                    loading="lazy"
                                    onError={() =>
                                        setLogoGagal((sebelumnya) => ({
                                            ...sebelumnya,
                                            [kanal.value]: true,
                                        }))
                                    }
                                    className="h-6 w-11 shrink-0 object-contain"
                                />
                            )}

                            <span className="min-w-0 flex-1 truncate">
                                {kanal.label}
                            </span>

                            {/*
                                Biaya layanan per kanal. Yang menentukan
                                kanal mana ditawarkan berhak tahu mana
                                yang menagih Rp 4.000 dan mana yang
                                menagih persenan dari harga pelatihan.
                            */}
                            {kanal.fee > 0 && (
                                <span className="shrink-0 text-[11px] text-ds-ink-faint tabular-nums">
                                    {formatRupiah(kanal.fee)}
                                </span>
                            )}
                        </label>
                    ))}
                </div>
            )}

            {memuat && tersedia === null && (
                <div
                    className="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3"
                    aria-hidden
                >
                    {[0, 1, 2].map((i) => (
                        <div
                            key={i}
                            className="h-[42px] animate-pulse rounded-lg bg-ds-canvas"
                        />
                    ))}
                </div>
            )}

            {tersedia !== null && tersedia.length === 0 && (
                <p className={`mt-3 ${text.muted}`}>
                    Duitku tidak mengembalikan satu pun metode aktif.
                </p>
            )}
        </div>
    );
}

/**
 * Nama tiap pemeriksaan kesehatan gateway QRIS dalam bahasa manusia.
 *
 * Jawaban gateway memakai kunci teknis — "gobiz", "scheduler" — yang
 * tidak memberi tahu Owner apa yang harus ia perbaiki.
 */
const PEMERIKSAAN_QRIS: Record<string, string> = {
    database: 'Basis data gateway',
    scheduler: 'Penjadwal (cron) gateway',
    gobiz: 'Sesi GoPay Merchant',
    qris: 'QRIS statis merchant',
};

/**
 * Uji kesiapan gateway QRIS.
 *
 * Menjawab pertanyaan yang sebenarnya ditanyakan Owner — "kalau peserta
 * membayar sekarang, apakah akan tercatat?" — yang tidak terjawab oleh
 * kunci API yang sekadar tersimpan. Penjadwal gateway yang mati atau
 * sesi GoPay Merchant yang perlu login ulang membuat tagihan tetap
 * terbit tetapi tidak pernah dicocokkan dengan uang yang masuk.
 *
 * Ditekan sendiri, bukan dimuat saat halaman terbuka: pemeriksaannya
 * menyentuh layanan luar, dan Owner yang hanya ingin mengubah alamat
 * email tidak perlu menunggunya.
 */
function KesehatanQris({ terpasang }: { terpasang: boolean }) {
    const [memuat, setMemuat] = useState(false);
    const [hasil, setHasil] = useState<{
        ok: boolean;
        message: string;
        checks: Record<string, string>;
    } | null>(null);

    const periksa = useCallback(async () => {
        setMemuat(true);
        setHasil(null);

        try {
            const res = await fetch(qrisHealth().url, {
                headers: { Accept: 'application/json' },
            });

            if (!res.ok) {
                throw new Error(String(res.status));
            }

            setHasil(await res.json());
        } catch {
            setHasil({
                ok: false,
                message:
                    'Gateway QRIS tidak dapat dihubungi dari server ini. Periksa alamat API di atas.',
                checks: {},
            });
        } finally {
            setMemuat(false);
        }
    }, []);

    return (
        <div className={`${surface.inset} p-4`}>
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p className={text.label}>Kesiapan gateway</p>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Memeriksa basis data, penjadwal, sesi GoPay Merchant,
                        dan QRIS statis milik gateway.
                    </p>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={memuat}
                    onClick={() => void periksa()}
                >
                    {memuat ? 'Memeriksa…' : 'Periksa sekarang'}
                </Button>
            </div>

            {!terpasang && (
                <p className="mt-2 text-xs text-muted-foreground">
                    Pemeriksaan ini tidak memerlukan kunci API, jadi tetap dapat
                    dijalankan sebelum kuncinya diisi.
                </p>
            )}

            {hasil && (
                <div className="mt-3 space-y-2">
                    <p
                        className={`text-sm font-medium ${hasil.ok ? 'text-emerald-700' : 'text-amber-700'}`}
                    >
                        {hasil.message}
                    </p>

                    {Object.entries(hasil.checks).length > 0 && (
                        <ul className="space-y-1">
                            {Object.entries(hasil.checks).map(
                                ([nama, keadaan]) => (
                                    <li
                                        key={nama}
                                        className="flex items-center justify-between gap-3 text-xs"
                                    >
                                        <span className="text-muted-foreground">
                                            {PEMERIKSAAN_QRIS[nama] ?? nama}
                                        </span>
                                        <span
                                            className={
                                                keadaan === 'ok'
                                                    ? 'font-medium text-emerald-700'
                                                    : 'font-medium text-destructive'
                                            }
                                        >
                                            {keadaan === 'ok'
                                                ? 'siap'
                                                : 'perlu diperiksa'}
                                        </span>
                                    </li>
                                ),
                            )}
                        </ul>
                    )}
                </div>
            )}
        </div>
    );
}

export default function Integrations({
    settings,
    secrets,
    webhookUrl,
    emailWebhookUrl,
    duitkuCallbackUrl,
    duitkuChannels,
    qrisCallbackUrl,
    pushServiceWorkerInstalled,
    pushServiceWorkerUrl,
    emailWebhookRegistered,
    docsUrl,
}: Props) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const [copied, setCopied] = useState(false);

    const apiKeySet = secrets['integration.kirim.api_key'];
    const secretSet = secrets['integration.kirim.notif_webhook_secret'];
    const duitkuKeySet = secrets['integration.duitku.api_key'];
    const qrisKeySet = secrets['integration.qris.api_key'];
    const qrisWebhookSecretSet = secrets['integration.qris.webhook_secret'];
    const wasendKeySet = secrets['integration.wasend.api_key'];
    const turnstileSecretSet = secrets['integration.turnstile.secret_key'];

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
                    <p className="rounded-md bg-rose-100 px-4 py-3 text-sm text-rose-800">
                        {errors.webhook}
                    </p>
                )}

                {errors.test && (
                    <p className="rounded-md bg-rose-100 px-4 py-3 text-sm text-rose-800">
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
                        className={`flex items-center gap-1.5 ${text.muted} hover:underline`}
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
                        Uji Koneksi Email
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        disabled={!wasendKeySet}
                        onClick={() => router.post(testWhatsapp().url)}
                    >
                        Uji Koneksi WhatsApp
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
                                            <span className="ml-2 inline-flex items-center gap-1 text-xs text-emerald-700">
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
                                    <Deferred
                                        data="sendingDomains"
                                        fallback={<SendingDomainSkeleton />}
                                        rescue={() => (
                                            <SendingDomainManual
                                                defaultValue={
                                                    settings[DOMAIN_KEY]
                                                }
                                                error={formErrors[DOMAIN_KEY]}
                                            />
                                        )}
                                    >
                                        <SendingDomainPicker
                                            defaultValue={settings[DOMAIN_KEY]}
                                            error={formErrors[DOMAIN_KEY]}
                                        />
                                    </Deferred>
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
                                    Daftar domain diambil otomatis dari akun
                                    kirim.id Anda setelah kunci API tersimpan.
                                    Email pengirim harus memakai domain yang
                                    dipilih di atas. Hanya domain berstatus{' '}
                                    <strong>aktif</strong> yang bisa mengirim —
                                    yang lain masih menunggu verifikasi DNS,
                                    tetapi tetap boleh dipilih sekarang agar
                                    pengiriman langsung jalan begitu
                                    verifikasinya selesai.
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

                                <div className={`${surface.inset} p-4`}>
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
                                        onClick={() => hapus(unregister().url)}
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
                                                <span className="ml-2 inline-flex items-center gap-1 text-xs text-emerald-700">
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

                                <div
                                    className={`rounded-lg border p-4 ${
                                        pushServiceWorkerInstalled
                                            ? 'bg-muted/40'
                                            : 'border-amber-300 bg-amber-50 '
                                    }`}
                                >
                                    <p className={text.label}>
                                        Berkas service worker
                                    </p>

                                    {pushServiceWorkerInstalled ? (
                                        <p className="mt-1.5 text-xs text-muted-foreground">
                                            Terpasang. Pastikan terbuka di{' '}
                                            <code>{pushServiceWorkerUrl}</code>,
                                            lalu tekan{' '}
                                            <strong>Periksa pemasangan</strong>{' '}
                                            di dasbor kirim.id.
                                        </p>
                                    ) : (
                                        <>
                                            <p className="mt-1.5 text-xs text-amber-900">
                                                Belum ada. Tanpa berkas ini,
                                                snippet notifikasi tidak berbuat
                                                apa-apa — peramban tidak punya
                                                tempat menerima notifikasinya.
                                            </p>
                                            <ol className="mt-2 list-decimal space-y-1 pl-4 text-xs text-muted-foreground">
                                                <li>
                                                    Di kirim.id &rarr;
                                                    Notifikasi &rarr; Situs,
                                                    tekan{' '}
                                                    <strong>
                                                        Unduh kirim-push-sw.js
                                                    </strong>
                                                    .
                                                </li>
                                                <li>
                                                    Taruh berkasnya di direktori{' '}
                                                    <code>public/</code> pada
                                                    repositori, lalu deploy —
                                                    supaya ikut terbawa setiap
                                                    pemasangan ulang.
                                                </li>
                                                <li>
                                                    Pastikan terbuka di{' '}
                                                    <code>
                                                        {pushServiceWorkerUrl}
                                                    </code>
                                                    , lalu tekan{' '}
                                                    <strong>
                                                        Periksa pemasangan
                                                    </strong>
                                                    .
                                                </li>
                                            </ol>
                                            <p className="mt-2 text-xs text-muted-foreground">
                                                Isi berkasnya tidak
                                                didokumentasikan kirim.id, jadi
                                                harus diunduh — tidak bisa
                                                dibuatkan dari sini.
                                            </p>
                                        </>
                                    )}

                                    <p className="mt-2 text-xs text-muted-foreground">
                                        Alamat situs di kirim.id harus sama
                                        persis dengan yang dibuka pengunjung.
                                        Peramban menganggap <code>www.</code>{' '}
                                        dan tanpa <code>www.</code> sebagai dua
                                        situs berbeda.
                                    </p>
                                </div>

                                <div className={`${surface.inset} p-4`}>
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

                                <div className={`${surface.inset} p-4`}>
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
                                        Cara Pembayaran yang Ditawarkan
                                    </h2>
                                </div>

                                <p className="text-xs text-muted-foreground">
                                    Saklar ini menentukan apa yang dilihat
                                    peserta saat mendaftar. Mematikan sebuah
                                    cara pembayaran TIDAK menghapus
                                    kredensialnya — pakai ini untuk menutup
                                    jalur yang sedang bermasalah, lalu buka lagi
                                    tanpa mengetik ulang apa pun. Tagihan yang
                                    sudah terbit dengan cara itu tetap dapat
                                    diselesaikan.
                                </p>

                                <div className="grid gap-4 sm:grid-cols-3">
                                    <SelectField
                                        name="integration[manual][enabled]"
                                        label="Transfer manual"
                                        defaultValue={
                                            settings[
                                                'integration.manual.enabled'
                                            ]
                                        }
                                        options={[
                                            { value: '1', label: 'Aktif' },
                                            { value: '0', label: 'Mati' },
                                        ]}
                                        error={
                                            formErrors[
                                                'integration.manual.enabled'
                                            ]
                                        }
                                    />
                                    <SelectField
                                        name="integration[duitku][enabled]"
                                        label="Duitku"
                                        defaultValue={
                                            settings[
                                                'integration.duitku.enabled'
                                            ]
                                        }
                                        options={[
                                            { value: '1', label: 'Aktif' },
                                            { value: '0', label: 'Mati' },
                                        ]}
                                        error={
                                            formErrors[
                                                'integration.duitku.enabled'
                                            ]
                                        }
                                    />
                                    <SelectField
                                        name="integration[qris][enabled]"
                                        label="QRIS"
                                        defaultValue={
                                            settings['integration.qris.enabled']
                                        }
                                        options={[
                                            { value: '1', label: 'Aktif' },
                                            { value: '0', label: 'Mati' },
                                        ]}
                                        error={
                                            formErrors[
                                                'integration.qris.enabled'
                                            ]
                                        }
                                    />
                                </div>

                                <p className="text-xs text-muted-foreground">
                                    Sebuah cara pembayaran baru muncul di layar
                                    peserta bila saklarnya aktif DAN
                                    kredensialnya sudah diisi. Setidaknya satu
                                    harus tetap aktif; bila tidak ada yang
                                    tersisa, transfer manual tetap ditawarkan
                                    agar pendaftaran tidak buntu.
                                </p>
                            </section>

                            <section
                                className={`${surface.card} space-y-4 p-5`}
                            >
                                <div className="flex items-center gap-2">
                                    <QrCode
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                    <h2 className={text.sectionTitle}>
                                        Pembayaran QRIS
                                    </h2>
                                </div>

                                <p className="text-xs text-muted-foreground">
                                    Gateway QRIS mandiri di atas akun GoPay
                                    Merchant. Peserta memindai satu QR dengan
                                    e-wallet atau m-banking apa pun, dan tagihan
                                    lunas begitu uangnya cocok. Nominal yang
                                    dibayar selalu ditambah kode unik Rp 1–999
                                    dari gateway supaya tiap tagihan dapat
                                    dibedakan.
                                </p>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <TextField
                                        name="integration[qris][base_url]"
                                        label="Alamat API"
                                        defaultValue={
                                            settings[
                                                'integration.qris.base_url'
                                            ]
                                        }
                                        error={
                                            formErrors[
                                                'integration.qris.base_url'
                                            ]
                                        }
                                    />
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="qris_api_key">
                                            Kunci API
                                            {qrisKeySet && (
                                                <span className="ml-2 inline-flex items-center gap-1 text-xs text-emerald-700">
                                                    <CheckCircle2
                                                        className="size-3"
                                                        aria-hidden
                                                    />
                                                    tersimpan
                                                </span>
                                            )}
                                        </Label>
                                        <Input
                                            id="qris_api_key"
                                            name="integration[qris][api_key]"
                                            type="password"
                                            autoComplete="off"
                                            placeholder={
                                                qrisKeySet
                                                    ? 'Biarkan kosong untuk mempertahankan'
                                                    : 'Kunci API dari Admin gateway QRIS'
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-1.5 sm:col-span-2">
                                        <Label htmlFor="qris_webhook_secret">
                                            Webhook secret
                                            {qrisWebhookSecretSet && (
                                                <span className="ml-2 inline-flex items-center gap-1 text-xs text-emerald-700">
                                                    <CheckCircle2
                                                        className="size-3"
                                                        aria-hidden
                                                    />
                                                    tersimpan
                                                </span>
                                            )}
                                        </Label>
                                        <Input
                                            id="qris_webhook_secret"
                                            name="integration[qris][webhook_secret]"
                                            type="password"
                                            autoComplete="off"
                                            placeholder={
                                                qrisWebhookSecretSet
                                                    ? 'Biarkan kosong untuk mempertahankan'
                                                    : 'Webhook secret dari Admin gateway → Pengaturan'
                                            }
                                        />
                                        <p className="text-xs text-muted-foreground">
                                            Berbeda dari kunci API dan tidak
                                            boleh tertukar: kunci API dipakai
                                            memanggil gateway, webhook secret
                                            hanya untuk memeriksa keaslian
                                            webhook yang masuk. Tanpa secret
                                            ini, setiap webhook ditolak dan
                                            pelunasan baru tercatat lewat
                                            rekonsiliasi terjadwal.
                                        </p>
                                    </div>
                                </div>

                                <div className={`${surface.inset} p-4`}>
                                    <p className={text.label}>URL webhook</p>
                                    <code className="mt-1.5 block truncate text-sm">
                                        {qrisCallbackUrl}
                                    </code>
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        Dikirim bersama setiap permintaan
                                        pembayaran, jadi tidak perlu didaftarkan
                                        di gateway. Keasliannya diperiksa dengan
                                        HMAC-SHA256 atas stempel waktu dan badan
                                        mentahnya; webhook yang tidak cocok,
                                        atau yang lebih tua dari 5 menit,
                                        ditolak dan tetap dicatat.
                                    </p>
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        Gateway hanya menerima alamat https yang
                                        dapat dijangkau dari internet. Di
                                        lingkungan lokal alamatnya http,
                                        sehingga webhook sengaja tidak
                                        didaftarkan dan pelunasan menunggu
                                        rekonsiliasi terjadwal.
                                    </p>
                                </div>

                                <KesehatanQris terpasang={qrisKeySet} />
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
                                                <span className="ml-2 inline-flex items-center gap-1 text-xs text-emerald-700">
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

                                <PilihKanalDuitku
                                    terpilih={duitkuChannels}
                                    terpasang={duitkuKeySet}
                                />

                                <div className={`${surface.inset} p-4`}>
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

                            <section
                                className={`${surface.card} space-y-4 p-5`}
                            >
                                <div className="flex items-center gap-2">
                                    <MessageCircle
                                        className="size-4 text-muted-foreground"
                                        aria-hidden
                                    />
                                    <h2 className={text.sectionTitle}>
                                        Notifikasi WhatsApp (WaSend)
                                    </h2>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="wasend_api_key">
                                            Kunci API
                                            {wasendKeySet && (
                                                <span className="ml-2 inline-flex items-center gap-1 text-xs text-emerald-700">
                                                    <CheckCircle2
                                                        className="size-3"
                                                        aria-hidden
                                                    />
                                                    tersimpan
                                                </span>
                                            )}
                                        </Label>
                                        <Input
                                            id="wasend_api_key"
                                            name="integration[wasend][api_key]"
                                            type="password"
                                            autoComplete="off"
                                            placeholder={
                                                wasendKeySet
                                                    ? 'Biarkan kosong untuk mempertahankan'
                                                    : 'ws_… dari wasend.web.id → API Keys'
                                            }
                                        />
                                        {formErrors[
                                            'integration.wasend.api_key'
                                        ] && (
                                            <p className="text-xs text-rose-600">
                                                {
                                                    formErrors[
                                                        'integration.wasend.api_key'
                                                    ]
                                                }
                                            </p>
                                        )}
                                    </div>

                                    <TextField
                                        name="integration[wasend][session]"
                                        label="Nama session"
                                        defaultValue={
                                            settings[
                                                'integration.wasend.session'
                                            ]
                                        }
                                        error={
                                            formErrors[
                                                'integration.wasend.session'
                                            ]
                                        }
                                    />

                                    <SelectField
                                        name="integration[wasend][enabled]"
                                        label="Notifikasi WhatsApp"
                                        defaultValue={
                                            settings[
                                                'integration.wasend.enabled'
                                            ]
                                        }
                                        options={[
                                            { value: '1', label: 'Aktif' },
                                            {
                                                value: '0',
                                                label: 'Mati (kredensial tetap tersimpan)',
                                            },
                                        ]}
                                        error={
                                            formErrors[
                                                'integration.wasend.enabled'
                                            ]
                                        }
                                    />
                                </div>

                                <div className={`${surface.inset} p-4`}>
                                    <p className="text-xs text-muted-foreground">
                                        Nama session diambil dari wasend.web.id
                                        → Sessions, dan harus berstatus{' '}
                                        <strong>WORKING</strong> agar pesan
                                        dapat terkirim. Tombol uji di bawah
                                        memeriksa statusnya tanpa mengirim pesan
                                        percobaan — pesan percobaan menghabiskan
                                        kuota harian dan masuk ke WhatsApp orang
                                        sungguhan.
                                    </p>
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        Selama saklar di atas mati, seluruh
                                        notifikasi WhatsApp dilewati dan dicatat
                                        sebagai "dilewati" — bukan gagal.
                                    </p>
                                </div>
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
                                        Penyaring Bot (Cloudflare Turnstile)
                                    </h2>
                                </div>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <TextField
                                        name="integration[turnstile][site_key]"
                                        label="Site key"
                                        defaultValue={
                                            settings[
                                                'integration.turnstile.site_key'
                                            ]
                                        }
                                        error={
                                            formErrors[
                                                'integration.turnstile.site_key'
                                            ]
                                        }
                                        hint="Diawali 0x. Nilai ini memang tampil di halaman publik."
                                    />

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="turnstile_secret_key">
                                            Secret key
                                            {turnstileSecretSet && (
                                                <span className="ml-2 inline-flex items-center gap-1 text-xs text-emerald-700">
                                                    <CheckCircle2
                                                        className="size-3"
                                                        aria-hidden
                                                    />
                                                    tersimpan
                                                </span>
                                            )}
                                        </Label>
                                        <Input
                                            id="turnstile_secret_key"
                                            name="integration[turnstile][secret_key]"
                                            type="password"
                                            autoComplete="off"
                                            placeholder={
                                                turnstileSecretSet
                                                    ? 'Biarkan kosong untuk mempertahankan'
                                                    : '0x… dari dash.cloudflare.com → Turnstile'
                                            }
                                        />
                                        {formErrors[
                                            'integration.turnstile.secret_key'
                                        ] && (
                                            <p className="text-xs text-rose-600">
                                                {
                                                    formErrors[
                                                        'integration.turnstile.secret_key'
                                                    ]
                                                }
                                            </p>
                                        )}
                                    </div>

                                    <SelectField
                                        name="integration[turnstile][enabled]"
                                        label="Penyaring bot"
                                        defaultValue={
                                            settings[
                                                'integration.turnstile.enabled'
                                            ]
                                        }
                                        options={[
                                            { value: '1', label: 'Aktif' },
                                            {
                                                value: '0',
                                                label: 'Mati (kredensial tetap tersimpan)',
                                            },
                                        ]}
                                        error={
                                            formErrors[
                                                'integration.turnstile.enabled'
                                            ]
                                        }
                                    />
                                </div>

                                <div className={`${surface.inset} p-4`}>
                                    <p className="text-xs text-muted-foreground">
                                        Dipasang di formulir Kontak, Pelatihan
                                        Perusahaan, Daftar Akun, dan Masuk
                                        dengan Kode WhatsApp — yang
                                        penyalahgunaannya berbiaya nyata, karena
                                        setiap pengiriman berarti satu pesan
                                        WhatsApp atau email terkirim.
                                    </p>
                                    <p className="mt-2 text-xs text-muted-foreground">
                                        Penyaringnya baru berjalan bila saklar
                                        di atas aktif <strong>dan</strong> kedua
                                        kunci terisi. Selama salah satunya
                                        kosong, keempat formulir itu berjalan
                                        persis seperti sebelumnya — bukan
                                        menolak semua pengunjung.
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
