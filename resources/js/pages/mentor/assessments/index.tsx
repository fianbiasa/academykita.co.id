import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import { Flash } from '@/components/admin/flash';
import {
    SelectField,
    TextAreaField,
    TextField,
} from '@/components/admin/resource-field';
import { EmptyState } from '@/components/public/empty-state';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { store, update } from '@/routes/mentor/assessments';

interface Option {
    value: string;
    label: string;
}

interface AssessmentRow {
    id: number;
    typeLabel: string;
    methodLabel: string;
    result: string;
    resultLabel: string;
    score: string | null;
    conductedAt: string | null;
    notes: string | null;
    lspName: string | null;
}

interface Participant {
    enrollmentId: number;
    name: string | null;
    registrationNumber: string;
    batchCode: string | null;
    schemeName: string | null;
    assessments: AssessmentRow[];
}

function AssessmentFields({
    types,
    methods,
    results,
    row,
    errors,
}: {
    types: Option[];
    methods: Option[];
    results: Option[];
    row?: AssessmentRow;
    errors: Record<string, string>;
}) {
    return (
        <>
            <div className="grid gap-4 sm:grid-cols-3">
                <SelectField
                    name="type"
                    label="Jenis"
                    defaultValue={row ? undefined : 'asesmen'}
                    options={types}
                    error={errors.type}
                />
                <SelectField
                    name="method"
                    label="Metode"
                    defaultValue={row ? undefined : 'tatap_muka'}
                    options={methods}
                    error={errors.method}
                />
                <SelectField
                    name="result"
                    label="Hasil"
                    defaultValue={row?.result ?? 'pending'}
                    options={results}
                    error={errors.result}
                />
                <TextField
                    name="score"
                    label="Nilai"
                    type="number"
                    min={0}
                    max={100}
                    defaultValue={row?.score}
                    error={errors.score}
                />
                <TextField
                    name="conducted_at"
                    label="Tanggal pelaksanaan"
                    type="date"
                    defaultValue={row?.conductedAt}
                    error={errors.conducted_at}
                />
                <TextField
                    name="lsp_name"
                    label="LSP yang menaungi"
                    defaultValue={row?.lspName}
                    error={errors.lsp_name}
                />
            </div>

            <TextAreaField
                name="notes"
                label="Catatan asesor"
                rows={3}
                defaultValue={row?.notes}
                error={errors.notes}
            />
        </>
    );
}

export default function MentorAssessmentIndex({
    isAssessor,
    participants,
    types,
    methods,
    results,
}: {
    isAssessor: boolean;
    participants: Participant[];
    types: Option[];
    methods: Option[];
    results: Option[];
}) {
    const [open, setOpen] = useState<number | null>(null);

    return (
        <>
            <Head title="Asesmen" />

            <div className={layout.page}>
                <Flash />

                <div>
                    <h1 className={text.pageTitle}>Asesmen Kompetensi</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Peserta pada batch yang Anda ampu.
                    </p>
                </div>

                {!isAssessor && (
                    <p className="rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        Akun Anda belum ditandai sebagai asesor berlisensi,
                        sehingga hasil asesmen belum dapat Anda tetapkan.
                        Hubungi Owner untuk menyalakannya.
                    </p>
                )}

                {participants.length === 0 ? (
                    <EmptyState
                        title="Belum ada peserta"
                        description="Peserta akan tampil di sini setelah pendaftarannya diverifikasi."
                    />
                ) : (
                    participants.map((person) => (
                        <section
                            key={person.enrollmentId}
                            className={`${surface.card} p-5`}
                        >
                            <div className="flex flex-wrap items-center gap-3">
                                <div className="min-w-0 flex-1">
                                    <p className="font-semibold">
                                        {person.name}
                                    </p>
                                    <p
                                        className={`mt-0.5 text-xs ${text.muted}`}
                                    >
                                        {person.registrationNumber} ·{' '}
                                        {person.batchCode} · {person.schemeName}
                                    </p>
                                </div>
                                {isAssessor && (
                                    <Button
                                        size="sm"
                                        onClick={() =>
                                            setOpen(
                                                open === person.enrollmentId
                                                    ? null
                                                    : person.enrollmentId,
                                            )
                                        }
                                    >
                                        Catat Asesmen
                                    </Button>
                                )}
                            </div>

                            {person.assessments.length > 0 && (
                                <ul className="mt-3 divide-y">
                                    {person.assessments.map((row) => (
                                        <li key={row.id} className="py-2.5">
                                            <div className="flex flex-wrap items-center gap-3 text-sm">
                                                <span className="font-medium">
                                                    {row.typeLabel}
                                                </span>
                                                <span className="text-muted-foreground">
                                                    {row.methodLabel}
                                                </span>
                                                <span
                                                    className={
                                                        row.result ===
                                                        'kompeten'
                                                            ? 'text-emerald-700 dark:text-emerald-400'
                                                            : row.result ===
                                                                'belum_kompeten'
                                                              ? 'text-rose-600'
                                                              : 'text-muted-foreground'
                                                    }
                                                >
                                                    {row.resultLabel}
                                                </span>
                                                {row.score && (
                                                    <span className="text-xs text-muted-foreground">
                                                        nilai {row.score}
                                                    </span>
                                                )}
                                                {row.conductedAt && (
                                                    <span className="text-xs text-muted-foreground">
                                                        {row.conductedAt}
                                                    </span>
                                                )}
                                            </div>

                                            {isAssessor && (
                                                <Form
                                                    {...update.form(row.id)}
                                                    className="mt-3 space-y-3 rounded-lg border bg-muted/30 p-4"
                                                    options={{
                                                        preserveScroll: true,
                                                    }}
                                                >
                                                    {({
                                                        processing,
                                                        errors,
                                                    }) => (
                                                        <>
                                                            <AssessmentFields
                                                                types={types}
                                                                methods={
                                                                    methods
                                                                }
                                                                results={
                                                                    results
                                                                }
                                                                row={row}
                                                                errors={errors}
                                                            />
                                                            <Button
                                                                type="submit"
                                                                size="sm"
                                                                variant="outline"
                                                                disabled={
                                                                    processing
                                                                }
                                                            >
                                                                Perbarui
                                                            </Button>
                                                        </>
                                                    )}
                                                </Form>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            )}

                            {open === person.enrollmentId && (
                                <Form
                                    {...store.form(person.enrollmentId)}
                                    className="mt-4 space-y-3 rounded-lg border bg-muted/30 p-4"
                                    options={{ preserveScroll: true }}
                                    onSuccess={() => setOpen(null)}
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <AssessmentFields
                                                types={types}
                                                methods={methods}
                                                results={results}
                                                errors={errors}
                                            />
                                            <Button
                                                type="submit"
                                                size="sm"
                                                disabled={processing}
                                            >
                                                Simpan Asesmen
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            )}
                        </section>
                    ))
                )}
            </div>
        </>
    );
}

MentorAssessmentIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/mentor' },
            { title: 'Asesmen', href: '/mentor/asesmen' },
        ]}
    >
        {page}
    </AppLayout>
);
