import { Form, Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { MediaImage } from '@/components/public/media-image';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { submit } from '@/routes/peserta/quizzes';

interface QuestionRow {
    id: number;
    type: string;
    text: string;
    imagePath: string | null;
    score: number;
    options: { id: number; text: string; imagePath: string | null }[];
}

function formatClock(seconds: number): string {
    const m = Math.floor(seconds / 60);
    const s = seconds % 60;

    return `${m}:${s.toString().padStart(2, '0')}`;
}

export default function QuizTake({
    attempt,
    quiz,
    questions,
}: {
    attempt: { id: number; number: number; secondsRemaining: number | null };
    quiz: { title: string; durationMinutes: number | null };
    questions: QuestionRow[];
}) {
    const [remaining, setRemaining] = useState(attempt.secondsRemaining);

    /*
     * Pewaktu di peramban hanya alat bantu; batas waktunya ditegakkan
     * server saat pengumpulan. Yang dilakukan di sini adalah mengumpulkan
     * otomatis begitu habis, supaya peserta tidak kehilangan jawabannya
     * karena lupa menekan tombol.
     */
    useEffect(() => {
        if (remaining === null) {
            return;
        }

        if (remaining <= 0) {
            router.post(submit(attempt.id).url, {}, { preserveScroll: true });

            return;
        }

        const timer = setTimeout(() => setRemaining(remaining - 1), 1000);

        return () => clearTimeout(timer);
    }, [remaining, attempt.id]);

    return (
        <>
            <Head title={quiz.title} />

            <div className={layout.page}>
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={text.pageTitle}>{quiz.title}</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            Percobaan ke-{attempt.number} · {questions.length}{' '}
                            soal
                        </p>
                    </div>
                    {remaining !== null && (
                        <div
                            className={`rounded-lg px-4 py-2 font-mono text-lg font-bold ${
                                remaining < 60
                                    ? 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300'
                                    : 'bg-muted'
                            }`}
                        >
                            {formatClock(remaining)}
                        </div>
                    )}
                </div>

                <Form {...submit.form(attempt.id)} className="space-y-4">
                    {({ processing }) => (
                        <>
                            {questions.map((question, index) => (
                                <section
                                    key={question.id}
                                    className={`${surface.card} p-5`}
                                >
                                    <p className="font-medium">
                                        {index + 1}. {question.text}
                                        <span className="ml-2 text-xs text-muted-foreground">
                                            ({question.score} poin)
                                        </span>
                                    </p>

                                    {question.imagePath && (
                                        <MediaImage
                                            path={question.imagePath}
                                            alt={question.text}
                                            width={480}
                                            height={320}
                                            className="mt-3 rounded-lg border"
                                        />
                                    )}

                                    {question.type === 'essay' ? (
                                        <textarea
                                            name={`answers[${question.id}][text]`}
                                            rows={6}
                                            className="mt-3 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                            placeholder="Tulis jawaban Anda…"
                                        />
                                    ) : (
                                        <ul className="mt-3 space-y-2">
                                            {question.options.map((option) => (
                                                <li key={option.id}>
                                                    <label className="flex items-start gap-3 rounded-md border px-3 py-2 text-sm hover:bg-muted/60">
                                                        <input
                                                            type={
                                                                question.type ===
                                                                'multiple_choice'
                                                                    ? 'checkbox'
                                                                    : 'radio'
                                                            }
                                                            name={`answers[${question.id}][options][]`}
                                                            value={option.id}
                                                            className="mt-0.5"
                                                        />
                                                        <span className="min-w-0 flex-1">
                                                            {option.text}
                                                            {option.imagePath && (
                                                                <MediaImage
                                                                    path={
                                                                        option.imagePath
                                                                    }
                                                                    alt={
                                                                        option.text
                                                                    }
                                                                    width={240}
                                                                    height={160}
                                                                    className="mt-2 rounded border"
                                                                />
                                                            )}
                                                        </span>
                                                    </label>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </section>
                            ))}

                            <Button type="submit" disabled={processing}>
                                Kumpulkan Jawaban
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

QuizTake.layout = (page: React.ReactNode) => (
    <AppLayout breadcrumbs={[{ title: 'Kelas Saya', href: '/peserta/kelas' }]}>
        {page}
    </AppLayout>
);
