import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, Clock, XCircle } from 'lucide-react';
import { MediaImage } from '@/components/public/media-image';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { show } from '@/routes/peserta/quizzes';

interface AnswerRow {
    questionText: string | null;
    imagePath: string | null;
    maxScore: number | null;
    scoreAwarded: string;
    isCorrect: boolean | null;
    answerText: string | null;
    feedback: string | null;
    selectedOptionIds: number[];
    options: { id: number; text: string; isCorrect: boolean }[];
    explanation: string | null;
}

export default function QuizResult({
    attempt,
    quiz,
    answers,
}: {
    attempt: {
        id: number;
        number: number;
        score: string | null;
        maxScore: string | null;
        isPassed: boolean | null;
        awaitsGrading: boolean;
        timeSpentSeconds: number | null;
    };
    quiz: {
        id: number;
        title: string;
        passingScore: number;
        showCorrectAnswers: boolean;
    };
    answers: AnswerRow[];
}) {
    return (
        <>
            <Head title={`Hasil ${quiz.title}`} />

            <div className={layout.page}>
                <Link
                    href={show(quiz.id)}
                    className={`${text.muted} hover:underline`}
                >
                    {quiz.title}
                </Link>

                <section className={`${surface.card} p-6 text-center`}>
                    {attempt.awaitsGrading ? (
                        <>
                            <Clock
                                className="mx-auto size-8 text-amber-600"
                                aria-hidden
                            />
                            <p className="mt-3 text-lg font-bold">
                                Menunggu penilaian
                            </p>
                            <p className={`mt-1 ${text.muted}`}>
                                Ada jawaban esai yang perlu dinilai mentor.
                                Nilai akhirnya muncul setelah itu.
                            </p>
                        </>
                    ) : (
                        <>
                            {attempt.isPassed ? (
                                <CheckCircle2
                                    className="mx-auto size-8 text-emerald-600"
                                    aria-hidden
                                />
                            ) : (
                                <XCircle
                                    className="mx-auto size-8 text-rose-600"
                                    aria-hidden
                                />
                            )}
                            <p className="mt-3 text-lg font-bold">
                                {attempt.isPassed ? 'Lulus' : 'Belum Lulus'}
                            </p>
                        </>
                    )}

                    <p className="mt-2 text-3xl font-extrabold">
                        {attempt.score} / {attempt.maxScore}
                    </p>
                    <p className={`mt-1 ${text.muted}`}>
                        Percobaan ke-{attempt.number} · batas lulus{' '}
                        {quiz.passingScore}%
                    </p>

                    <p className="mt-3 text-[13px] text-ds-ink-soft">
                        Latihan mandiri — hasil ini tidak memengaruhi
                        penyelesaian kelas maupun penerbitan sertifikat Anda.
                    </p>
                </section>

                {!quiz.showCorrectAnswers && (
                    <p className={`${text.muted} text-center`}>
                        Kunci jawaban tidak ditampilkan untuk kuis ini.
                    </p>
                )}

                {answers.map((answer, index) => (
                    <section key={index} className={`${surface.card} p-5`}>
                        <div className="flex items-start gap-3">
                            <span className="text-sm font-semibold text-muted-foreground">
                                {index + 1}.
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="text-sm font-medium">
                                    {answer.questionText}
                                </p>

                                {answer.imagePath && (
                                    <MediaImage
                                        path={answer.imagePath}
                                        alt={answer.questionText ?? ''}
                                        width={400}
                                        height={260}
                                        className="mt-2 rounded-lg border"
                                    />
                                )}

                                {answer.answerText !== null && (
                                    <div
                                        className={`mt-2 ${surface.inset} p-3 text-sm whitespace-pre-wrap`}
                                    >
                                        {answer.answerText}
                                    </div>
                                )}

                                {answer.options.length > 0 && (
                                    <ul className="mt-2 space-y-1 text-sm">
                                        {answer.options.map((option) => {
                                            const chosen =
                                                answer.selectedOptionIds.includes(
                                                    option.id,
                                                );

                                            return (
                                                <li
                                                    key={option.id}
                                                    className={
                                                        option.isCorrect
                                                            ? 'font-medium text-emerald-700'
                                                            : chosen
                                                              ? 'text-rose-600'
                                                              : 'text-muted-foreground'
                                                    }
                                                >
                                                    {option.isCorrect
                                                        ? '✓'
                                                        : chosen
                                                          ? '✗'
                                                          : '·'}{' '}
                                                    {option.text}
                                                </li>
                                            );
                                        })}
                                    </ul>
                                )}

                                {answer.explanation && (
                                    <p className={`mt-2 text-xs ${text.muted}`}>
                                        <strong>Pembahasan:</strong>{' '}
                                        {answer.explanation}
                                    </p>
                                )}

                                {answer.feedback && (
                                    <p className="mt-2 rounded-md bg-muted/60 px-3 py-2 text-xs">
                                        <strong>Umpan balik mentor:</strong>{' '}
                                        {answer.feedback}
                                    </p>
                                )}
                            </div>
                            <span className="shrink-0 text-sm font-semibold">
                                {answer.scoreAwarded}/{answer.maxScore}
                            </span>
                        </div>
                    </section>
                ))}
            </div>
        </>
    );
}

QuizResult.layout = (page: React.ReactNode) => (
    <AppLayout breadcrumbs={[{ title: 'Kelas Saya', href: '/peserta/kelas' }]}>
        {page}
    </AppLayout>
);
