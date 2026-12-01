import { Form, Head, setLayoutProps } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasskeyVerify from '@/components/passkey-verify';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { whatsapp as masukWhatsApp } from '@/routes/masuk';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/lib/i18n';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

type Props = {
    status?: string;
    canResetPassword: boolean;
};

/*
 * Tanpa tabIndex sama sekali. Starter kit memberi nomor 1–5 pada
 * kolomnya; tabindex positif membuat elemen itu melompat ke DEPAN seluruh
 * urutan tab halaman — mendahului tombol passkey dan pengalih bahasa —
 * dan urutan alaminya sudah benar tanpa bantuan apa pun.
 */
export default function Login({ status, canResetPassword }: Props) {
    const { t } = useTranslation();

    /*
     * Judul dan keterangan layout ditetapkan di dalam komponen, bukan
     * lewat `Login.layout = {...}` seperti sebelumnya. Objek di luar
     * komponen dirakit sekali saat berkasnya dimuat, jadi teksnya akan
     * membeku di bahasa halaman pertama yang dibuka pengunjung.
     */
    setLayoutProps({
        title: t('auth.login_title'),
        description: t('auth.login_description'),
    });

    return (
        <>
            <Head title={t('auth.login_head')} />

            <PasskeyVerify />

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="email">{t('auth.email')}</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus
                                    autoComplete="email"
                                    placeholder="email@example.com"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <div className="flex items-center">
                                    <Label htmlFor="password">
                                        {t('auth.password')}
                                    </Label>
                                    {canResetPassword && (
                                        <TextLink
                                            href={request()}
                                            className="ml-auto text-sm"
                                        >
                                            {t('auth.forgot_password')}
                                        </TextLink>
                                    )}
                                </div>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    autoComplete="current-password"
                                    placeholder={t('auth.password')}
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="flex items-center space-x-3">
                                <Checkbox id="remember" name="remember" />
                                <Label htmlFor="remember">
                                    {t('auth.remember_me')}
                                </Label>
                            </div>

                            <Button
                                type="submit"
                                variant="brand"
                                className="mt-4 w-full"
                                disabled={processing}
                                data-test="login-button"
                            >
                                {processing && <Spinner />}
                                {t('auth.login_submit')}
                            </Button>
                        </div>

                        {/*
                            Peserta tidak punya kata sandi: akunnya lahir
                            dari formulir pendaftaran pelatihan, dan
                            nomornya sudah terbukti di sana. Tanpa jalan
                            ini, mereka berdiri di depan kolom sandi yang
                            tidak pernah mereka isi.
                        */}
                        <div className="text-center text-sm text-muted-foreground">
                            <TextLink href={masukWhatsApp()}>
                                Masuk dengan kode WhatsApp
                            </TextLink>
                        </div>

                        <div className="text-center text-sm text-muted-foreground">
                            {t('auth.no_account')}{' '}
                            <TextLink href={register()}>
                                {t('auth.sign_up')}
                            </TextLink>
                        </div>
                    </>
                )}
            </Form>

            {status && (
                <div className="mb-4 text-center text-sm font-medium text-green-600">
                    {status}
                </div>
            )}
        </>
    );
}
