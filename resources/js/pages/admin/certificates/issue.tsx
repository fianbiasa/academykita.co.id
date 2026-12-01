import { Form, Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Flash } from '@/components/admin/flash';
import { EmptyState } from '@/components/public/empty-state';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { index, issue } from '@/routes/admin/certificates';
import { store } from '@/routes/admin/certificates/issue';
import { Input } from '@/components/ui/input';

interface Candidate {
    enrollmentId: number;
    registrationNumber: string;
    participantName: string;
    statusLabel: string;
    attendancePercent: number;
    attendanceCounted: number;
    attendancePresent: number;
    blockers: string[];
    eligible: boolean;
    certificateNumber: string | null;
}

interface Props {
    batches: {
        id: number;
        code: string;
        schemeName: string;
        startDate: string;
    }[];
    types: { value: string; label: string }[];
    issuers: { value: string; label: string }[];
    filters: { batch: number | null; tipe: string };
    batch: {
        id: number;
        code: string;
        schemeName: string;
        validityMonths: number | null;
    } | null;
    candidates: Candidate[];
    minimumAttendance: number;
}

export default function CertificateIssue({
    batches,
    types,
    issuers,
    filters,
    batch,
    candidates,
    minimumAttendance,
}: Props) {
    const [selected, setSelected] = useState<number[]>([]);

    /*
     * Pilihan direset setiap kali daftarnya berganti. Tanpa ini, id peserta
     * dari batch sebelumnya masih ikut terkirim ketika staf berpindah batch.
     */
    useEffect(() => setSelected([]), [candidates]);

    const eligible = candidates.filter((row) => row.eligible);

    const toggle = (id: number) =>
        setSelected((previous) =>
            previous.includes(id)
                ? previous.filter((value) => value !== id)
                : [...previous, id],
        );

    const apply = (next: Record<string, string | undefined>) =>
        router.get(
            issue().url,
            {
                batch: filters.batch ?? undefined,
                tipe: filters.tipe,
                ...next,
            },
            { preserveState: false, replace: true },
        );

    return (
        <>
            <Head title="Terbitkan Sertifikat" />

            <div className={layout.page}>
                <Flash />

                <Link
                    href={index()}
                    className={`inline-flex items-center gap-1.5 ${text.muted} hover:text-foreground`}
                >
                    <ArrowLeft className="size-4" aria-hidden />
                    Kembali ke daftar sertifikat
                </Link>

                <div>
                    <h1 className={text.pageTitle}>Terbitkan Sertifikat</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Pilih batch, lalu centang peserta yang sertifikatnya
                        akan diterbitkan. Kehadiran minimum saat ini{' '}
                        {minimumAttendance}%.
                    </p>
                </div>

                <div className="flex flex-wrap gap-3">
                    <select
                        value={filters.batch ?? ''}
                        onChange={(event) =>
                            apply({ batch: event.target.value || undefined })
                        }
                        aria-label="Pilih batch"
                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option value="">Pilih batch…</option>
                        {batches.map((item) => (
                            <option key={item.id} value={item.id}>
                                {item.code} — {item.schemeName}
                            </option>
                        ))}
                    </select>

                    <select
                        value={filters.tipe}
                        onChange={(event) =>
                            apply({ tipe: event.target.value })
                        }
                        aria-label="Jenis sertifikat"
                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        {types.map((type) => (
                            <option key={type.value} value={type.value}>
                                {type.label}
                            </option>
                        ))}
                    </select>
                </div>

                {batch === null ? (
                    <EmptyState
                        title="Pilih batch terlebih dahulu"
                        description="Kelayakan sertifikat dihitung per batch: kehadiran, hasil asesmen, dan penyelesaian kelas online peserta di dalamnya."
                    />
                ) : (
                    <Form
                        {...store.form()}
                        onSuccess={() => setSelected([])}
                        className="space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="batch_id"
                                    value={batch.id}
                                />
                                <input
                                    type="hidden"
                                    name="type"
                                    value={filters.tipe}
                                />
                                {selected.map((id) => (
                                    <input
                                        key={id}
                                        type="hidden"
                                        name="enrollment_ids[]"
                                        value={id}
                                    />
                                ))}

                                <div className={`${surface.card} p-5`}>
                                    <h2 className={text.sectionTitle}>
                                        Lembaga penerbit
                                    </h2>
                                    <div className="mt-3 grid gap-4 sm:grid-cols-2">
                                        <div>
                                            <label
                                                htmlFor="issuer"
                                                className={text.label}
                                            >
                                                Diterbitkan oleh
                                            </label>
                                            <select
                                                id="issuer"
                                                name="issuer"
                                                defaultValue="kita"
                                                className="mt-1 h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm"
                                            >
                                                {issuers.map((item) => (
                                                    <option
                                                        key={item.value}
                                                        value={item.value}
                                                    >
                                                        {item.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div>
                                            <label
                                                htmlFor="issuer_name"
                                                className={text.label}
                                            >
                                                Nama lembaga (opsional)
                                            </label>
                                            <Input
                                                id="issuer_name"
                                                name="issuer_name"
                                                className="mt-1"
                                                placeholder="Mis. LSP K3 ICCOSH"
                                            />
                                        </div>
                                    </div>
                                    <p className={`mt-3 ${text.muted}`}>
                                        Masa berlaku mengikuti skema:{' '}
                                        {batch.validityMonths
                                            ? `${batch.validityMonths} bulan sejak tanggal terbit`
                                            : 'tanpa batas'}
                                        .
                                    </p>
                                </div>

                                {errors.enrollment_ids && (
                                    <p className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-rose-ink transition-colors hover:bg-ds-rose">
                                        {errors.enrollment_ids}
                                    </p>
                                )}

                                <div className={surface.card}>
                                    <div className="flex items-center justify-between border-b px-5 py-3">
                                        <h2 className={text.sectionTitle}>
                                            Peserta {batch.code}
                                        </h2>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setSelected(
                                                    selected.length ===
                                                        eligible.length
                                                        ? []
                                                        : eligible.map(
                                                              (row) =>
                                                                  row.enrollmentId,
                                                          ),
                                                )
                                            }
                                            className={`${text.muted} hover:text-foreground`}
                                        >
                                            {selected.length === eligible.length
                                                ? 'Batalkan pilihan'
                                                : `Pilih semua yang layak (${eligible.length})`}
                                        </button>
                                    </div>

                                    {candidates.length === 0 ? (
                                        <p
                                            className={`px-5 py-8 text-center ${text.muted}`}
                                        >
                                            Belum ada peserta pada batch ini.
                                        </p>
                                    ) : (
                                        <ul className="divide-y">
                                            {candidates.map((row) => (
                                                <li
                                                    key={row.enrollmentId}
                                                    className="flex gap-3 px-5 py-3"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        checked={selected.includes(
                                                            row.enrollmentId,
                                                        )}
                                                        disabled={!row.eligible}
                                                        onChange={() =>
                                                            toggle(
                                                                row.enrollmentId,
                                                            )
                                                        }
                                                        aria-label={`Pilih ${row.participantName}`}
                                                        className="mt-1 size-4"
                                                    />
                                                    <div className="min-w-0 flex-1">
                                                        <p className="font-medium">
                                                            {
                                                                row.participantName
                                                            }
                                                        </p>
                                                        <p className="font-mono text-xs text-muted-foreground">
                                                            {
                                                                row.registrationNumber
                                                            }{' '}
                                                            · {row.statusLabel}{' '}
                                                            · kehadiran{' '}
                                                            {
                                                                row.attendancePercent
                                                            }
                                                            % (
                                                            {
                                                                row.attendancePresent
                                                            }
                                                            /
                                                            {
                                                                row.attendanceCounted
                                                            }
                                                            )
                                                        </p>

                                                        {row.certificateNumber && (
                                                            <p className="mt-1 inline-flex items-center gap-1.5 text-xs text-emerald-700">
                                                                <CheckCircle2
                                                                    className="size-3.5"
                                                                    aria-hidden
                                                                />
                                                                Sudah terbit:{' '}
                                                                {
                                                                    row.certificateNumber
                                                                }
                                                            </p>
                                                        )}

                                                        {row.blockers.length >
                                                            0 && (
                                                            <ul className="mt-1 space-y-0.5 text-xs text-amber-700">
                                                                {row.blockers.map(
                                                                    (
                                                                        blocker,
                                                                    ) => (
                                                                        <li
                                                                            key={
                                                                                blocker
                                                                            }
                                                                        >
                                                                            {
                                                                                blocker
                                                                            }
                                                                        </li>
                                                                    ),
                                                                )}
                                                            </ul>
                                                        )}
                                                    </div>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </div>

                                <Button
                                    type="submit"
                                    disabled={
                                        processing || selected.length === 0
                                    }
                                >
                                    Terbitkan {selected.length} Sertifikat
                                </Button>
                            </>
                        )}
                    </Form>
                )}
            </div>
        </>
    );
}

CertificateIssue.layout = (page: React.ReactNode) => (
    <AppLayout>{page}</AppLayout>
);
