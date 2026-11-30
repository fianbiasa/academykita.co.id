import { Form, Head, Link } from '@inertiajs/react';
import { Flash } from '@/components/admin/flash';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { index, store } from '@/routes/mentor/grading';

interface AnswerRow {
    id: number;
    questionText: string | null;
    maxScore: number | null;
    answerText: string | null;
    scoreAwarded: string;
    feedback: string | null;
    isGraded: boolean;
}

export default function GradingShow({
    attempt,
    answers,
}: {
    attempt: {
        id: number;
        quizTitle: string | null;
        participantName: string | null;
        attemptNumber: number;
        score: string | null;
        maxScore: string | null;
        isPassed: boolean | null;
    };
    answers: AnswerRow[];
}) {
    return (
        <>
            <Head title={`Nilai ${attempt.participantName}`} />

            <div className={layout.page}>
                <Flash />

                <div>
                    <Link
                        href={index()}
                        className={`${text.muted} hover:underline`}
                    >
                        Penilaian
                    </Link>
                    <h1 className={`mt-1 ${text.pageTitle}`}>
                        {attempt.participantName}
                    </h1>
                    <p className={`mt-1 ${text.muted}`}>
                        {attempt.quizTitle} · percobaan ke-
                        {attempt.attemptNumber} · nilai sementara{' '}
                        {attempt.score ?? 0} dari {attempt.maxScore ?? 0}
                    </p>
                </div>

                {answers.map((answer) => (
                    <section key={answer.id} className={`${surface.card} p-5`}>
                        <p className="font-medium">{answer.questionText}</p>

                        <div
                            className={`mt-3 ${surface.inset} p-4 text-sm whitespace-pre-wrap`}
                        >
                            {answer.answerText || (
                                <span className="text-muted-foreground">
                                    Peserta tidak menjawab.
                                </span>
                            )}
                        </div>

                        <Form
                            {...store.form(answer.id)}
                            className="mt-4 flex flex-wrap items-end gap-3"
                            options={{ preserveScroll: true }}
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor={`score-${answer.id}`}>
                                            Nilai (maks {answer.maxScore})
                                        </Label>
                                        <Input
                                            id={`score-${answer.id}`}
                                            name="score"
                                            type="number"
                                            step="0.5"
                                            min={0}
                                            max={answer.maxScore ?? undefined}
                                            defaultValue={answer.scoreAwarded}
                                            className="w-28"
                                        />
                                        {errors.score && (
                                            <p className="text-sm text-rose-600">
                                                {errors.score}
                                            </p>
                                        )}
                                    </div>
                                    <div className="grid flex-1 gap-1.5">
                                        <Label htmlFor={`fb-${answer.id}`}>
                                            Umpan balik
                                        </Label>
                                        <Input
                                            id={`fb-${answer.id}`}
                                            name="feedback"
                                            defaultValue={answer.feedback ?? ''}
                                        />
                                    </div>
                                    <Button type="submit" disabled={processing}>
                                        {answer.isGraded
                                            ? 'Perbarui'
                                            : 'Simpan Nilai'}
                                    </Button>
                                </>
                            )}
                        </Form>
                    </section>
                ))}
            </div>
        </>
    );
}

GradingShow.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/mentor' },
            { title: 'Penilaian', href: '/mentor/penilaian' },
        ]}
    >
        {page}
    </AppLayout>
);
