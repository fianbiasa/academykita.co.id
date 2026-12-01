import { Form, Head, router, setLayoutProps } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import {
    send as kirimKode,
    verify as verifikasiKode,
} from '@/routes/two-factor/whatsapp';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { useMemo, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';
import { useTranslation } from '@/lib/i18n';
import { store } from '@/routes/two-factor/login';

export default function TwoFactorChallenge() {
    const { t } = useTranslation();
    const [showRecoveryInput, setShowRecoveryInput] = useState<boolean>(false);
    const [modeWhatsApp, setModeWhatsApp] = useState<boolean>(false);
    const [code, setCode] = useState<string>('');

    const authConfigContent = useMemo<{
        title: string;
        description: string;
        toggleText: string;
    }>(() => {
        if (showRecoveryInput) {
            return {
                title: t('auth.two_factor_recovery_title'),
                description: t('auth.two_factor_recovery_description'),
                toggleText: t('auth.two_factor_recovery_toggle'),
            };
        }

        return {
            title: t('auth.two_factor_code_title'),
            description: t('auth.two_factor_code_description'),
            toggleText: t('auth.two_factor_code_toggle'),
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [showRecoveryInput, t]);

    setLayoutProps({
        title: authConfigContent.title,
        description: authConfigContent.description,
    });

    const toggleRecoveryMode = (clearErrors: () => void): void => {
        setShowRecoveryInput(!showRecoveryInput);
        clearErrors();
        setCode('');
    };

    return (
        <>
            <Head title={t('auth.two_factor_head')} />

            <div className="space-y-6">
                <Form
                    {...store.form()}
                    className="space-y-4"
                    resetOnError
                    resetOnSuccess={!showRecoveryInput}
                >
                    {({ errors, processing, clearErrors }) => (
                        <>
                            {showRecoveryInput ? (
                                <>
                                    <Input
                                        name="recovery_code"
                                        type="text"
                                        placeholder={t(
                                            'auth.two_factor_recovery_placeholder',
                                        )}
                                        autoFocus={showRecoveryInput}
                                        required
                                    />
                                    <InputError
                                        message={errors.recovery_code}
                                    />
                                </>
                            ) : (
                                <div className="flex flex-col items-center justify-center space-y-3 text-center">
                                    <div className="flex w-full items-center justify-center">
                                        <InputOTP
                                            name="code"
                                            maxLength={OTP_MAX_LENGTH}
                                            value={code}
                                            onChange={(value) => setCode(value)}
                                            disabled={processing}
                                            pattern={REGEXP_ONLY_DIGITS}
                                            autoFocus
                                        >
                                            <InputOTPGroup>
                                                {Array.from(
                                                    { length: OTP_MAX_LENGTH },
                                                    (_, index) => (
                                                        <InputOTPSlot
                                                            key={index}
                                                            index={index}
                                                        />
                                                    ),
                                                )}
                                            </InputOTPGroup>
                                        </InputOTP>
                                    </div>
                                    <InputError message={errors.code} />
                                </div>
                            )}

                            <Button
                                type="submit"
                                variant="brand"
                                className="w-full"
                                disabled={processing}
                            >
                                {t('auth.two_factor_continue')}
                            </Button>

                            <div className="text-center text-sm text-muted-foreground">
                                <span>{t('auth.two_factor_or')}</span>
                                <button
                                    type="button"
                                    className="cursor-pointer text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current!"
                                    onClick={() =>
                                        toggleRecoveryMode(clearErrors)
                                    }
                                >
                                    {authConfigContent.toggleText}
                                </button>
                            </div>
                        </>
                    )}
                </Form>

                {/*
                    Pilihan kedua, bukan pengganti. Aplikasi authenticator
                    tetap yang utama; jalur ini untuk keadaan ketika
                    authenticator tidak terjangkau — ponsel tertinggal,
                    aplikasi terhapus, atau email pemulihan sedang macet.
                */}
                <div className="mt-6 border-t pt-6">
                    {!modeWhatsApp ? (
                        <button
                            type="button"
                            onClick={() => {
                                setModeWhatsApp(true);
                                router.post(
                                    kirimKode().url,
                                    {},
                                    {
                                        preserveScroll: true,
                                    },
                                );
                            }}
                            className="flex w-full items-center justify-center gap-2 rounded-lg border px-4 py-2.5 text-sm font-medium transition-colors hover:bg-muted"
                        >
                            <MessageCircle className="size-4" aria-hidden />
                            Kirim kode lewat WhatsApp
                        </button>
                    ) : (
                        <Form {...verifikasiKode.form()} className="space-y-3">
                            {({ processing: memproses, errors: galat }) => (
                                <>
                                    <p className="text-center text-sm text-muted-foreground">
                                        Kode 6 digit dikirim ke WhatsApp Anda.
                                        Berlaku 5 menit.
                                    </p>

                                    <Input
                                        name="kode"
                                        inputMode="numeric"
                                        autoComplete="one-time-code"
                                        maxLength={6}
                                        placeholder="123456"
                                        className="text-center tracking-[0.5em]"
                                        autoFocus
                                    />
                                    <InputError message={galat.kode} />
                                    <InputError message={galat.wa} />

                                    <Button
                                        type="submit"
                                        variant="brand"
                                        className="w-full"
                                        disabled={memproses}
                                    >
                                        Masuk dengan Kode WhatsApp
                                    </Button>

                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.post(
                                                kirimKode().url,
                                                {},
                                                {
                                                    preserveScroll: true,
                                                },
                                            )
                                        }
                                        className="w-full text-center text-sm text-muted-foreground underline underline-offset-4"
                                    >
                                        Kirim ulang kode
                                    </button>
                                </>
                            )}
                        </Form>
                    )}
                </div>
            </div>
        </>
    );
}
