import { Form, Head } from '@inertiajs/react';
import { CalendarDays, Check, MapPin } from 'lucide-react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PublicLayout from '@/layouts/public-layout';
import { formatDateRange, formatRupiah } from '@/lib/format';
import { account, code, pay, resend } from '@/routes/batches/register';

interface Batch {
    code: string;
    schemeName: string;
    startDate: string;
    endDate: string;
    locationName: string | null;
    price: number;
}

interface Metode {
    value: string;
    label: string;
    description: string;
}

type Langkah = 'data' | 'kode' | 'bayar';

interface Props {
    batch: Batch;
    langkah: Langkah;
    calon: { name: string; phoneMasked: string | null } | null;
    pengguna: { name: string; email: string } | null;
    metode: Metode[];
}

const URUTAN: { kunci: Langkah; judul: string }[] = [
    { kunci: 'data', judul: 'Data Diri' },
    { kunci: 'kode', judul: 'Verifikasi' },
    { kunci: 'bayar', judul: 'Pembayaran' },
];

export default function Daftar({
    batch,
    langkah,
    calon,
    pengguna,
    metode,
}: Props) {
    const posisi = URUTAN.findIndex((l) => l.kunci === langkah);

    return (
        <>
            <Head title={`Daftar — ${batch.schemeName}`} />

            <div className="mx-auto max-w-3xl px-4 py-10">
                <RingkasanBatch batch={batch} />

                <Langkahnya posisi={posisi} />

                <div className="mt-6 rounded-2xl border border-kita-navy-100 bg-white p-6 shadow-sm">
                    {langkah === 'data' && <IsiData batchCode={batch.code} />}
                    {langkah === 'kode' && (
                        <MasukkanKode batchCode={batch.code} calon={calon} />
                    )}
                    {langkah === 'bayar' && (
                        <PilihPembayaran
                            batchCode={batch.code}
                            metode={metode}
                            pengguna={pengguna}
                            price={batch.price}
                        />
                    )}
                </div>
            </div>
        </>
    );
}

function RingkasanBatch({ batch }: { batch: Batch }) {
    return (
        <div className="rounded-2xl bg-kita-navy-900 p-6 text-white">
            <p className="text-xs font-semibold tracking-wide text-kita-green-400 uppercase">
                {batch.code}
            </p>
            <h1 className="mt-1 text-xl font-bold">{batch.schemeName}</h1>
            <div className="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm text-white/80">
                <span className="inline-flex items-center gap-1.5">
                    <CalendarDays className="size-4" />
                    {formatDateRange(batch.startDate, batch.endDate)}
                </span>
                {batch.locationName && (
                    <span className="inline-flex items-center gap-1.5">
                        <MapPin className="size-4" />
                        {batch.locationName}
                    </span>
                )}
            </div>
            <p className="mt-4 text-2xl font-bold text-kita-green-400">
                {formatRupiah(batch.price)}
            </p>
        </div>
    );
}

/**
 * Penanda langkah. Tiga titik, bukan bilah persentase: yang perlu
 * diketahui pendaftar adalah tinggal berapa langkah lagi, bukan angka
 * kemajuan yang tidak berarti apa-apa.
 */
function Langkahnya({ posisi }: { posisi: number }) {
    return (
        <ol className="mt-6 flex items-center gap-2">
            {URUTAN.map((l, i) => {
                const selesai = i < posisi;
                const kini = i === posisi;

                return (
                    <li
                        key={l.kunci}
                        className="flex flex-1 items-center gap-2"
                    >
                        <span
                            className={`flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-bold ${
                                selesai
                                    ? 'bg-kita-green-500 text-white'
                                    : kini
                                      ? 'bg-kita-navy-900 text-white'
                                      : 'bg-kita-navy-100 text-kita-navy-400'
                            }`}
                        >
                            {selesai ? <Check className="size-4" /> : i + 1}
                        </span>
                        <span
                            className={`text-sm font-medium ${
                                kini
                                    ? 'text-kita-navy-900'
                                    : 'text-kita-navy-400'
                            }`}
                        >
                            {l.judul}
                        </span>
                        {i < URUTAN.length - 1 && (
                            <span className="hidden h-px flex-1 bg-kita-navy-100 sm:block" />
                        )}
                    </li>
                );
            })}
        </ol>
    );
}

function IsiData({ batchCode }: { batchCode: string }) {
    return (
        <>
            <h2 className="text-base font-bold text-kita-navy-900">
                Data Diri
            </h2>
            <p className="mt-1 text-sm text-kita-navy-500">
                Akun Anda dibuat otomatis dari data ini. Tidak perlu mendaftar
                terpisah.
            </p>

            <Form
                {...account.form(batchCode)}
                disableWhileProcessing
                className="mt-5 grid gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="name">Nama lengkap</Label>
                            <Input id="name" name="name" required autoFocus />
                            <InputError message={errors.name} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email</Label>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    autoComplete="email"
                                    required
                                />
                                <InputError message={errors.email} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="phone">Nomor WhatsApp</Label>
                                <Input
                                    id="phone"
                                    name="phone"
                                    type="tel"
                                    inputMode="tel"
                                    placeholder="0812xxxxxxxx"
                                    required
                                />
                                <InputError message={errors.phone} />
                                <p className="text-xs text-kita-navy-500">
                                    Kode verifikasi dikirim ke nomor ini.
                                </p>
                            </div>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="city">Kota</Label>
                            <Input id="city" name="city" required />
                            <InputError message={errors.city} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="address">Alamat</Label>
                            <Input id="address" name="address" required />
                            <InputError message={errors.address} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="password">Kata sandi</Label>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    autoComplete="new-password"
                                    required
                                />
                                <InputError message={errors.password} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="password_confirmation">
                                    Ulangi kata sandi
                                </Label>
                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    required
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                />
                            </div>
                        </div>

                        <Button
                            type="submit"
                            disabled={processing}
                            className="bg-kita-green-500 text-kita-navy-950 hover:bg-kita-green-hover"
                        >
                            Kirim Kode Verifikasi
                        </Button>
                    </>
                )}
            </Form>
        </>
    );
}

function MasukkanKode({
    batchCode,
    calon,
}: {
    batchCode: string;
    calon: Props['calon'];
}) {
    return (
        <>
            <h2 className="text-base font-bold text-kita-navy-900">
                Masukkan Kode
            </h2>
            <p className="mt-1 text-sm text-kita-navy-500">
                Kami mengirim 6 digit ke WhatsApp{' '}
                <span className="font-semibold text-kita-navy-900">
                    {calon?.phoneMasked ?? 'Anda'}
                </span>
                . Berlaku 5 menit.
            </p>

            <Form
                {...code.form(batchCode)}
                disableWhileProcessing
                className="mt-5 grid gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="kode">Kode verifikasi</Label>
                            <Input
                                id="kode"
                                name="kode"
                                inputMode="numeric"
                                autoComplete="one-time-code"
                                maxLength={6}
                                required
                                autoFocus
                                className="text-center text-2xl tracking-[0.5em]"
                            />
                            <InputError message={errors.kode} />
                        </div>

                        <Button
                            type="submit"
                            disabled={processing}
                            className="bg-kita-green-500 text-kita-navy-950 hover:bg-kita-green-hover"
                        >
                            Verifikasi
                        </Button>
                    </>
                )}
            </Form>

            <Form {...resend.form(batchCode)} className="mt-3">
                {({ processing }) => (
                    <button
                        type="submit"
                        disabled={processing}
                        className="text-sm font-medium text-kita-navy-600 underline-offset-4 hover:underline disabled:opacity-50"
                    >
                        Tidak menerima kode? Kirim ulang
                    </button>
                )}
            </Form>
        </>
    );
}

function PilihPembayaran({
    batchCode,
    metode,
    pengguna,
    price,
}: {
    batchCode: string;
    metode: Metode[];
    pengguna: Props['pengguna'];
    price: number;
}) {
    return (
        <>
            <h2 className="text-base font-bold text-kita-navy-900">
                Cara Pembayaran
            </h2>
            {pengguna && (
                <p className="mt-1 text-sm text-kita-navy-500">
                    Mendaftar sebagai{' '}
                    <span className="font-semibold text-kita-navy-900">
                        {pengguna.name}
                    </span>{' '}
                    ({pengguna.email})
                </p>
            )}

            <Form
                {...pay.form(batchCode)}
                disableWhileProcessing
                className="mt-5 grid gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-3">
                            {metode.map((m, i) => (
                                <label
                                    key={m.value}
                                    className="flex cursor-pointer items-start gap-3 rounded-xl border border-kita-navy-200 p-4 transition-colors has-checked:border-kita-navy-900 has-checked:bg-kita-navy-50"
                                >
                                    <input
                                        type="radio"
                                        name="metode"
                                        value={m.value}
                                        defaultChecked={i === 0}
                                        className="mt-1 size-4 accent-kita-navy-900"
                                    />
                                    <span>
                                        <span className="block text-sm font-semibold text-kita-navy-900">
                                            {m.label}
                                        </span>
                                        <span className="mt-0.5 block text-xs text-kita-navy-500">
                                            {m.description}
                                        </span>
                                    </span>
                                </label>
                            ))}
                        </div>
                        <InputError message={errors.metode} />
                        <InputError message={errors.batch} />

                        <Button
                            type="submit"
                            disabled={processing}
                            className="bg-kita-green-500 text-kita-navy-950 hover:bg-kita-green-hover"
                        >
                            Daftar & Bayar {formatRupiah(price)}
                        </Button>

                        <p className="text-center text-xs text-kita-navy-500">
                            Berkas persyaratan (KTP, ijazah, pas foto) diunggah
                            setelah pembayaran.
                        </p>
                    </>
                )}
            </Form>
        </>
    );
}

Daftar.layout = (page: React.ReactNode) => <PublicLayout>{page}</PublicLayout>;
