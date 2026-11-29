import { Link } from '@inertiajs/react';
import { BadgeCheck, CircleAlert, CircleX } from 'lucide-react';
import PublicLayout from '@/layouts/public-layout';
import { formatDate } from '@/lib/format';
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
    return (
        <>
            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        Hasil Verifikasi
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
                            Sertifikat tidak ditemukan
                        </h2>
                        <p className="mt-2 text-sm text-kita-navy-500">
                            Tautan ini tidak cocok dengan sertifikat mana pun
                            yang kami terbitkan. Periksa kembali kode QR atau
                            nomornya.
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
                                        ? 'Sertifikat sah dan berlaku'
                                        : `Sertifikat tidak berlaku — ${certificate.status}`}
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
                                label="Nomor sertifikat"
                                value={
                                    <span className="font-mono text-xs">
                                        {certificate.certificate_number}
                                    </span>
                                }
                            />
                            <Row
                                label="Pemegang"
                                value={certificate.holder_name}
                            />
                            <Row
                                label="Program"
                                value={certificate.scheme_name}
                            />
                            <Row label="Jenis" value={certificate.type} />
                            <Row label="Penerbit" value={certificate.issuer} />
                            <Row
                                label="Tanggal terbit"
                                value={formatDate(certificate.issued_at)}
                            />
                            <Row
                                label="Berlaku sampai"
                                value={
                                    certificate.valid_until
                                        ? formatDate(certificate.valid_until)
                                        : 'Tanpa batas masa berlaku'
                                }
                            />
                        </dl>
                    </div>
                )}

                <Link
                    href={form()}
                    className="mt-6 inline-block text-sm text-kita-navy-600 underline"
                >
                    Periksa sertifikat lain
                </Link>
            </div>
        </>
    );
}

VerificationResult.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
