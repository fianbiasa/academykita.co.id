import { Form, Head, Link, usePage } from '@inertiajs/react';
import { CheckCircle2, Clock, XCircle } from 'lucide-react';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { show as courseShow } from '@/routes/peserta/courses';
import { result, start } from '@/routes/peserta/quizzes';

interface AttemptRow {
    id: number;
    number: number;
    submittedAt: string | null;
    score: string | null;
    maxScore: string | null;
    isPassed: boolean | null;
    awaitsGrading: boolean;
}

export default function QuizShow({
    quiz,
    attempts,
    canStart,
}: {
    quiz: {
        id: number;
        title: string;
        typeLabel: string;
        description: string | null;
        passingScore: number;
        durationMinutes: number | null;
        maxAttempts: number | null;
        questionCount: number;
        courseSlug: string | null;
    };
    attempts: AttemptRow[];
    canStart: boolean;
}) {
    const { errors } = usePage<{ errors: Record<string, string> }>().props;

    return (
        <>
            <Head title={quiz.title} />

            <div className={layout.page}>
                {quiz.courseSlug && (
                    <Link
                        href={courseShow(quiz.courseSlug)}
                        className={`${text.muted} hover:underline`}
                    >
                        Kembali ke kelas
                    </Link>
                )}

                <div>
                    <h1 className={text.pageTitle}>{quiz.title}</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        {quiz.typeLabel} · {quiz.questionCount} soal · lulus di{' '}
                        {quiz.passingScore}%
                    </p>
                </div>

                {/*
                    Kuis tidak menentukan apa pun: progres kelas dihitung
                    dari pelajaran yang diselesaikan, dan hasil kuis hanya
                    ditampilkan di sini. Tanpa keterangan ini, peserta yang
                    melihat "Belum Lulus" mengira sertifikatnya terancam.
                */}
                <p className="rounded-xl border border-ds-blue-200 bg-ds-blue-50 px-4 py-3 text-[13px] text-ds-ink-soft">
                    Kuis ini{' '}
                    <strong className="font-semibold text-ds-ink">
                        latihan mandiri
                    </strong>
                    . Hasilnya untuk mengukur pemahaman Anda sendiri, dan tidak
                    memengaruhi penyelesaian kelas maupun penerbitan sertifikat.
                </p>

                {errors.quiz && (
                    <p className="rounded-md bg-rose-100 px-4 py-3 text-sm text-rose-800">
                        {errors.quiz}
                    </p>
                )}

                <section className={`${surface.card} p-5`}>
                    {quiz.description && (
                        <p className="text-sm whitespace-pre-wrap">
                            {quiz.description}
                        </p>
                    )}

                    <ul className={`mt-3 space-y-1 text-sm ${text.muted}`}>
                        <li className="flex items-center gap-2">
                            <Clock className="size-3.5" aria-hidden />
                            {quiz.durationMinutes === null
                                ? 'Tanpa batas waktu'
                                : `Batas waktu ${quiz.durationMinutes} menit`}
                        </li>
                        <li>
                            {quiz.maxAttempts === null
                                ? 'Percobaan tidak dibatasi'
                                : `Maksimal ${quiz.maxAttempts} kali percobaan`}
                        </li>
                    </ul>

                    <Form {...start.form(quiz.id)} className="mt-5">
                        {({ processing }) => (
                            <Button
                                type="submit"
                                disabled={processing || !canStart}
                            >
                                {canStart
                                    ? 'Mulai Mengerjakan'
                                    : 'Batas Percobaan Tercapai'}
                            </Button>
                        )}
                    </Form>
                </section>

                {attempts.length > 0 && (
                    <section className={`${surface.card} p-5`}>
                        <h2 className={text.sectionTitle}>Riwayat Percobaan</h2>

                        <ul className="mt-3 divide-y">
                            {attempts.map((attempt) => (
                                <li
                                    key={attempt.id}
                                    className="flex flex-wrap items-center gap-3 py-2.5 text-sm"
                                >
                                    <span className="w-20 shrink-0 text-muted-foreground">
                                        Ke-{attempt.number}
                                    </span>
                                    <span className="min-w-0 flex-1 text-muted-foreground">
                                        {attempt.submittedAt ??
                                            'Belum dikumpulkan'}
                                    </span>
                                    {attempt.submittedAt && (
                                        <>
                                            <span>
                                                {attempt.score} /{' '}
                                                {attempt.maxScore}
                                            </span>
                                            {attempt.awaitsGrading ? (
                                                <span className="text-xs text-amber-700">
                                                    Menunggu penilaian
                                                </span>
                                            ) : attempt.isPassed ? (
                                                <CheckCircle2
                                                    className="size-4 text-emerald-600"
                                                    aria-hidden
                                                />
                                            ) : (
                                                <XCircle
                                                    className="size-4 text-rose-600"
                                                    aria-hidden
                                                />
                                            )}
                                            <Link
                                                href={result(attempt.id)}
                                                className="text-xs hover:underline"
                                            >
                                                Lihat hasil
                                            </Link>
                                        </>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </>
    );
}

QuizShow.layout = (page: React.ReactNode) => (
    <AppLayout breadcrumbs={[{ title: 'Kelas Saya', href: '/peserta/kelas' }]}>
        {page}
    </AppLayout>
);
