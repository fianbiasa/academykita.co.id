import { Form } from '@inertiajs/react';
import { ScanLine, ShieldCheck } from 'lucide-react';
import PublicLayout from '@/layouts/public-layout';
import { lookup } from '@/routes/certificates/verify';

export default function VerificationForm() {
    return (
        <>
            <div className="bg-kita-navy-950 py-14">
                <div className="mx-auto max-w-6xl px-4">
                    <h1 className="text-3xl font-bold text-white">
                        Verifikasi Sertifikat
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm text-white/70">
                        Periksa keaslian dan masa berlaku sertifikat yang
                        diterbitkan Kompetensi Indonesia Training Academy.
                    </p>
                </div>
            </div>

            <div className="mx-auto max-w-2xl px-4 py-12">
                <Form
                    {...lookup.form()}
                    className="rounded-xl border border-kita-navy-100 p-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <label
                                htmlFor="certificate_number"
                                className="text-sm font-semibold text-kita-navy-900"
                            >
                                Nomor sertifikat
                            </label>
                            <input
                                id="certificate_number"
                                name="certificate_number"
                                required
                                maxLength={60}
                                autoComplete="off"
                                placeholder="KITA/AK3U/2026/000123"
                                className="mt-2 w-full rounded-md border border-kita-navy-200 px-3 py-2 font-mono text-sm"
                            />
                            {errors.certificate_number && (
                                <p className="mt-2 text-sm text-rose-600">
                                    {errors.certificate_number}
                                </p>
                            )}

                            <button
                                type="submit"
                                disabled={processing}
                                className="mt-4 inline-flex items-center gap-2 rounded-md bg-kita-navy-950 px-5 py-2.5 text-sm font-medium text-white transition-opacity hover:opacity-90 disabled:opacity-60"
                            >
                                <ShieldCheck className="size-4" aria-hidden />
                                Periksa Sertifikat
                            </button>
                        </>
                    )}
                </Form>

                <div className="mt-6 flex gap-3 rounded-xl bg-kita-navy-50 p-5 text-sm text-kita-navy-600">
                    <ScanLine
                        className="size-5 shrink-0 text-kita-green-700"
                        aria-hidden
                    />
                    <p>
                        Setiap sertifikat KITA memuat kode QR. Memindainya
                        membuka halaman hasil verifikasi secara langsung tanpa
                        perlu mengetik nomornya.
                    </p>
                </div>
            </div>
        </>
    );
}

VerificationForm.layout = (page: React.ReactNode) => (
    <PublicLayout>{page}</PublicLayout>
);
