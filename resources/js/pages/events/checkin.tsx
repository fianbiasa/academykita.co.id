import { Form, Head } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, ScanLine, XCircle } from 'lucide-react';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { store } from '@/routes/events/checkin';

interface Props {
    registration: {
        ticketCode: string;
        name: string;
        email: string;
        companyName: string | null;
        jobTitle: string | null;
        status: string;
        statusLabel: string;
        isValid: boolean;
        invalidReason: string | null;
        checkedInLabel: string | null;
        checkedIn: boolean;
        checkedInByName: string | null;
    };
    event: {
        title: string;
        startsAtLabel: string;
        locationName: string | null;
    };
    justCheckedIn?: boolean;
    warning?: string | null;
    error?: string | null;
}

export default function EventCheckIn({
    registration,
    event,
    justCheckedIn,
    warning,
    error,
}: Props) {
    return (
        <>
            <Head title={`Presensi — ${registration.name}`} />

            <div className={`${layout.page} mx-auto max-w-xl`}>
                <div>
                    <h1 className={text.pageTitle}>Presensi Acara</h1>
                    <p className={`mt-1 ${text.muted}`}>{event.title}</p>
                </div>

                {error && (
                    <div className="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-200">
                        <XCircle
                            className="mt-0.5 size-5 shrink-0"
                            aria-hidden
                        />
                        <p>{error}</p>
                    </div>
                )}

                {justCheckedIn && (
                    <div className="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">
                        <CheckCircle2
                            className="mt-0.5 size-5 shrink-0"
                            aria-hidden
                        />
                        <p>Kehadiran tercatat. Persilakan masuk.</p>
                    </div>
                )}

                {warning && (
                    <div className="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">
                        <AlertTriangle
                            className="mt-0.5 size-5 shrink-0"
                            aria-hidden
                        />
                        <p>{warning}</p>
                    </div>
                )}

                <div className={`${surface.card} p-5`}>
                    <p className="text-lg font-semibold">{registration.name}</p>
                    <p className={text.muted}>{registration.email}</p>
                    {(registration.companyName || registration.jobTitle) && (
                        <p className={text.muted}>
                            {[registration.jobTitle, registration.companyName]
                                .filter(Boolean)
                                .join(' · ')}
                        </p>
                    )}
                    <p className={`mt-3 ${text.mono}`}>
                        {registration.ticketCode}
                    </p>

                    <dl className="mt-4 space-y-1 text-sm">
                        <div className="flex justify-between gap-4">
                            <dt className={text.label}>Status</dt>
                            <dd>{registration.statusLabel}</dd>
                        </div>
                        {registration.checkedInLabel && (
                            <div className="flex justify-between gap-4">
                                <dt className={text.label}>Waktu hadir</dt>
                                <dd>
                                    {registration.checkedInLabel} WIB
                                    {registration.checkedInByName &&
                                        ` · ${registration.checkedInByName}`}
                                </dd>
                            </div>
                        )}
                    </dl>
                </div>

                {!registration.isValid &&
                    registration.invalidReason &&
                    !error && (
                        <div className="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950 dark:text-rose-200">
                            <XCircle
                                className="mt-0.5 size-5 shrink-0"
                                aria-hidden
                            />
                            <p>{registration.invalidReason}</p>
                        </div>
                    )}

                {registration.isValid && !registration.checkedIn && (
                    <Form {...store.form(registration.ticketCode)}>
                        {({ processing }) => (
                            <button
                                type="submit"
                                disabled={processing}
                                className="inline-flex w-full items-center justify-center gap-2 rounded-md bg-primary px-5 py-3 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90 disabled:opacity-60"
                            >
                                <ScanLine className="size-4" aria-hidden />
                                Catat Kehadiran
                            </button>
                        )}
                    </Form>
                )}
            </div>
        </>
    );
}

EventCheckIn.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
