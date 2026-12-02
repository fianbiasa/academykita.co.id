import { Form, Head, setLayoutProps } from '@inertiajs/react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useTranslation } from '@/lib/i18n';
import { login } from '@/routes';
import { code, resend, store } from '@/routes/register';
import { Turnstile } from '@/components/public/turnstile';

interface Props {
    langkah: 'data' | 'kode';
    phoneMasked: string | null;
}

export default function Register({ langkah, phoneMasked }: Props) {
    const { t } = useTranslation();

    setLayoutProps({
        title: t('auth.register_title'),
        description:
            langkah === 'data'
                ? 'Tanpa kata sandi. Anda masuk dengan kode WhatsApp.'
                : `Kami mengirim 6 digit ke ${phoneMasked ?? 'nomor Anda'}.`,
    });

    return (
        <>
            <Head title={t('auth.register_head')} />

            {langkah === 'data' ? <IsiData /> : <MasukkanKode />}

            <p className="mt-6 text-center text-sm text-muted-foreground">
                {t('auth.have_account')}{' '}
                <TextLink href={login()}>{t('auth.login_submit')}</TextLink>
            </p>
        </>
    );
}

function IsiData() {
    return (
        <Form {...store.form()} disableWhileProcessing className="grid gap-5">
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="name">Nama lengkap</Label>
                        <Input
                            id="name"
                            name="name"
                            autoComplete="name"
                            required
                            autoFocus
                        />
                        <InputError message={errors.name} />
                    </div>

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
                        <p className="text-xs text-muted-foreground">
                            Kode verifikasi dikirim ke nomor ini, dan inilah
                            cara Anda masuk nanti.
                        </p>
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

                    <Turnstile error={errors['cf-turnstile-response']} />

                    <Button type="submit" disabled={processing}>
                        Kirim Kode Verifikasi
                    </Button>
                </>
            )}
        </Form>
    );
}

function MasukkanKode() {
    return (
        <>
            <Form
                {...code.form()}
                disableWhileProcessing
                className="grid gap-5"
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

                        <Button type="submit" disabled={processing}>
                            Verifikasi
                        </Button>
                    </>
                )}
            </Form>

            <Form {...resend.form()} className="mt-3 text-center">
                {({ processing }) => (
                    <button
                        type="submit"
                        disabled={processing}
                        className="text-sm font-medium text-muted-foreground underline-offset-4 hover:underline disabled:opacity-50"
                    >
                        Tidak menerima kode? Kirim ulang
                    </button>
                )}
            </Form>
        </>
    );
}
