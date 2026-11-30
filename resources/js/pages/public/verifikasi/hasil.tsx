import { Link } from '@inertiajs/react';
import { BadgeCheck, CircleAlert, CircleX } from 'lucide-react';
import PublicLayout from '@/layouts/public-layout';
import { formatDate } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { form } from '@/routes/certificates/verify';

interface Certificate {
    certificate_number: string;
    holder_name: string;
    scheme_name: string;
    type: string;
    issuer: string;
    issued_at: string;
    valid_until: string | null;
    status: string;
    is_valid: boolean;
    revocation_reason: string | null;
}

function Row({ label, value }: { label: string; value: React.ReactNode }) {
    return (
        <div className="flex flex-wrap justify-between gap-4 border-b border-kita-navy-100 py-3 last:border-0">
            <dt className="text-sm text-kita-navy-500">{label}</dt>
            <dd className="text-sm font-medium text-kita-navy-900">{value}</dd>
        </div>
    );
}

export default function VerificationResult({
    certificate,
}: {
    certificate: Certificate | null;
}) {
    const { t } = useTranslation();

    return (
        <>
            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        {t('verify_result.heading')}
                    </h1>
                </div>
            </div>

            <div className="mx-auto max-w-2xl px-4 py-12">
                {certificate === null ? (
                    <div className="rounded-xl border border-kita-navy-100 p-8 text-center">
                        <CircleX
                            className="mx-auto size-10 text-rose-600"
                            aria-hidden
                        />
                        <h2 className="mt-4 text-lg font-semibold text-kita-navy-900">
                            {t('verify_result.not_found_title')}
                        </h2>
                        <p className="mt-2 text-sm text-kita-navy-500">
                            {t('verify_result.not_found_description')}
                        </p>
                    </div>
                ) : (
                    <div className="rounded-xl border border-kita-navy-100 p-6">
                        <div
                            className={`flex items-center gap-3 rounded-lg px-4 py-3 ${
                                certificate.is_valid
                                    ? 'text-kita-green-900 bg-kita-green-100'
                                    : 'bg-rose-50 text-rose-800'
                            }`}
                        >
                            {certificate.is_valid ? (
                                <BadgeCheck className="size-6" aria-hidden />
                            ) : (
                                <CircleAlert className="size-6" aria-hidden />
                            )}
                            <div>
                                <p className="font-semibold">
                                    {certificate.is_valid
                                        ? t('verify_result.valid')
                                        : t('verify_result.invalid', {
                                              status: certificate.status,
                                          })}
                                </p>
                                {certificate.revocation_reason && (
                                    <p className="mt-0.5 text-sm">
                                        {certificate.revocation_reason}
                                    </p>
                                )}
                            </div>
                        </div>

                        <dl className="mt-6">
                            <Row
                                label={t('verify_result.number')}
                                value={
                                    <span className="font-mono text-xs">
                                        {certificate.certificate_number}
                                    </span>
                                }
                            />
                            <Row
                                label={t('verify_result.holder')}
                                value={certificate.holder_name}
                            />
                            <Row
                                label={t('verify_result.scheme')}
                                value={certificate.scheme_name}
                            />
                            <Row
                                label={t('verify_result.type')}
                                value={certificate.type}
                            />
                            <Row
                                label={t('verify_result.issuer')}
                                value={certificate.issuer}
                            />
                            <Row
                                label={t('verify_result.issued_at')}
                                value={formatDate(certificate.issued_at)}
                            />
                            <Row
                                label={t('verify_result.valid_until')}
                                value={
                                    certificate.valid_until
                                        ? formatDate(certificate.valid_until)
                                        : t('verify_result.no_expiry')
                                }
                            />
                        </dl>
                    </div>
                )}

                <Link
                    href={form()}
                    className="mt-6 inline-block text-sm text-kita-navy-600 underline"
                >
                    {t('verify_result.check_another')}
                </Link>
            </div>
        </>
    );
}

VerificationResult.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
