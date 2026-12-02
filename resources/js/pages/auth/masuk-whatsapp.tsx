import { Form, Head, setLayoutProps } from '@inertiajs/react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { login } from '@/routes';
import { send, verify } from '@/routes/masuk/whatsapp';
import { Turnstile } from '@/components/public/turnstile';

interface Props {
    langkah: 'nomor' | 'kode';
    phoneMasked: string | null;
}

export default function MasukWhatsApp({ langkah, phoneMasked }: Props) {
    setLayoutProps({
        title: 'Masuk dengan WhatsApp',
        description:
            langkah === 'nomor'
                ? 'Masukkan nomor WhatsApp yang Anda pakai saat mendaftar.'
                : `Kami mengirim 6 digit ke ${phoneMasked ?? 'nomor Anda'}.`,
    });

    return (
        <>
            <Head title="Masuk dengan WhatsApp" />

            {langkah === 'nomor' ? (
                <Form
                    {...send.form()}
                    disableWhileProcessing
                    className="grid gap-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="phone">Nomor WhatsApp</Label>
                                <Input
                                    id="phone"
                                    name="phone"
                                    type="tel"
                                    inputMode="tel"
                                    autoFocus
                                    required
                                    placeholder="0812xxxxxxxx"
                                />
                                <InputError message={errors.phone} />
                            </div>

                            <Turnstile
                                error={errors['cf-turnstile-response']}
                            />

                            <Button type="submit" disabled={processing}>
                                Kirim Kode
                            </Button>
                        </>
                    )}
                </Form>
            ) : (
                <Form
                    {...verify.form()}
                    disableWhileProcessing
                    className="grid gap-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="kode">Kode masuk</Label>
                                <Input
                                    id="kode"
                                    name="kode"
                                    inputMode="numeric"
                                    autoComplete="one-time-code"
                                    maxLength={6}
                                    autoFocus
                                    required
                                    className="text-center text-2xl tracking-[0.5em]"
                                />
                                <InputError message={errors.kode} />
                            </div>

                            <Button type="submit" disabled={processing}>
                                Masuk
                            </Button>
                        </>
                    )}
                </Form>
            )}

            <p className="mt-6 text-center text-sm text-muted-foreground">
                Punya kata sandi?{' '}
                <TextLink href={login()}>Masuk dengan kata sandi</TextLink>
            </p>
        </>
    );
}
