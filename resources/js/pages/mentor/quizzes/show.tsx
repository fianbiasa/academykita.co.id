import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Flash } from '@/components/admin/flash';
import {
    CheckboxField,
    SelectField,
    TextAreaField,
    TextField,
} from '@/components/admin/resource-field';
import InputError from '@/components/input-error';
import { MediaImage } from '@/components/public/media-image';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import {
    destroy as destroyQuestion,
    store as storeQuestion,
} from '@/routes/mentor/questions';
import { index, update } from '@/routes/mentor/quizzes';

interface Option {
    id: number;
    text: string;
    isCorrect: boolean;
}

interface QuestionRow {
    id: number;
    type: string;
    typeLabel: string;
    text: string;
    imagePath: string | null;
    score: number;
    explanation: string | null;
    options: Option[];
}

export default function MentorQuizShow({
    quiz,
    questions,
    types,
    questionTypes,
}: {
    quiz: {
        id: number;
        title: string;
        courseTitle: string | null;
        type: string;
        description: string | null;
        passing_score: number;
        duration_minutes: number | null;
        max_attempts: number | null;
        shuffle_questions: boolean;
        show_correct_answers: boolean;
        is_published: boolean;
    };
    questions: QuestionRow[];
    types: { value: string; label: string }[];
    questionTypes: { value: string; label: string }[];
}) {
    const [newType, setNewType] = useState('single_choice');
    const needsOptions = newType !== 'essay';

    return (
        <>
            <Head title={quiz.title} />

            <div className={layout.page}>
                <Flash />

                <div>
                    <Link
                        href={index()}
                        className={`${text.muted} hover:underline`}
                    >
                        Kuis
                    </Link>
                    <h1 className={`mt-1 ${text.pageTitle}`}>{quiz.title}</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        {quiz.courseTitle} · {questions.length} soal
                    </p>
                </div>

                <Form
                    {...update.form(quiz.id)}
                    className={`${surface.card} p-5`}
                    options={{ preserveScroll: true }}
                >
                    {({ processing, errors }) => (
                        <>
                            <h2 className={text.sectionTitle}>Pengaturan</h2>

                            <div className="mt-4 grid gap-4 sm:grid-cols-3">
                                <TextField
                                    name="title"
                                    label="Judul"
                                    defaultValue={quiz.title}
                                    error={errors.title}
                                    required
                                />
                                <SelectField
                                    name="type"
                                    label="Tipe"
                                    defaultValue={quiz.type}
                                    options={types}
                                />
                                <TextField
                                    name="passing_score"
                                    label="Nilai kelulusan"
                                    type="number"
                                    min={0}
                                    max={100}
                                    defaultValue={quiz.passing_score}
                                    error={errors.passing_score}
                                />
                                <TextField
                                    name="duration_minutes"
                                    label="Batas waktu (menit)"
                                    type="number"
                                    min={1}
                                    defaultValue={quiz.duration_minutes}
                                    error={errors.duration_minutes}
                                />
                                <TextField
                                    name="max_attempts"
                                    label="Batas percobaan"
                                    type="number"
                                    min={1}
                                    defaultValue={quiz.max_attempts}
                                    error={errors.max_attempts}
                                />
                            </div>

                            <p className={`mt-2 text-xs ${text.muted}`}>
                                Keduanya dikosongkan berarti tanpa batas.
                            </p>

                            <TextAreaField
                                name="description"
                                label="Petunjuk pengerjaan"
                                rows={3}
                                defaultValue={quiz.description}
                                className="mt-4"
                            />

                            <div className="mt-4 flex flex-wrap gap-6">
                                <CheckboxField
                                    name="shuffle_questions"
                                    label="Acak urutan soal"
                                    defaultChecked={quiz.shuffle_questions}
                                />
                                <CheckboxField
                                    name="show_correct_answers"
                                    label="Tampilkan kunci & pembahasan setelah selesai"
                                    defaultChecked={quiz.show_correct_answers}
                                />
                                <CheckboxField
                                    name="is_published"
                                    label="Terbitkan"
                                    defaultChecked={quiz.is_published}
                                />
                            </div>

                            <Button
                                type="submit"
                                className="mt-4"
                                disabled={processing}
                            >
                                Simpan Pengaturan
                            </Button>
                        </>
                    )}
                </Form>

                <section className="space-y-3">
                    <h2 className={text.sectionTitle}>Soal</h2>

                    {questions.map((question, index) => (
                        <div
                            key={question.id}
                            className={`${surface.card} p-5`}
                        >
                            <div className="flex flex-wrap items-start gap-3">
                                <span className="text-sm font-semibold text-muted-foreground">
                                    {index + 1}.
                                </span>
                                <div className="min-w-0 flex-1">
                                    <p className="text-sm">{question.text}</p>
                                    <p className={`mt-1 text-xs ${text.muted}`}>
                                        {question.typeLabel} · bobot{' '}
                                        {question.score}
                                    </p>
                                    {question.imagePath && (
                                        <MediaImage
                                            path={question.imagePath}
                                            alt={question.text}
                                            width={320}
                                            height={200}
                                            className="mt-2 rounded-lg border"
                                        />
                                    )}
                                    {question.options.length > 0 && (
                                        <ul className="mt-2 space-y-1 text-sm">
                                            {question.options.map((option) => (
                                                <li
                                                    key={option.id}
                                                    className={
                                                        option.isCorrect
                                                            ? 'font-medium text-emerald-700 dark:text-emerald-400'
                                                            : 'text-muted-foreground'
                                                    }
                                                >
                                                    {option.isCorrect
                                                        ? '✓'
                                                        : '·'}{' '}
                                                    {option.text}
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </div>
                                <button
                                    type="button"
                                    onClick={() => {
                                        if (confirm('Hapus soal ini?')) {
                                            router.delete(
                                                destroyQuestion(question.id)
                                                    .url,
                                            );
                                        }
                                    }}
                                    className="text-xs text-rose-600 hover:underline"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    ))}
                </section>

                <Form
                    {...storeQuestion.form(quiz.id)}
                    className={`${surface.card} space-y-4 p-5`}
                    resetOnSuccess
                >
                    {({ processing, errors }) => (
                        <>
                            <h2 className={text.sectionTitle}>Tambah Soal</h2>

                            <div className="grid gap-4 sm:grid-cols-3">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="qtype">Tipe soal</Label>
                                    <select
                                        id="qtype"
                                        name="type"
                                        value={newType}
                                        onChange={(event) =>
                                            setNewType(event.target.value)
                                        }
                                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                    >
                                        {questionTypes.map((option) => (
                                            <option
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <TextField
                                    name="score"
                                    label="Bobot nilai"
                                    type="number"
                                    min={1}
                                    defaultValue={1}
                                    error={errors.score}
                                />
                                <div className="grid gap-1.5">
                                    <Label htmlFor="qimage">
                                        Gambar (opsional)
                                    </Label>
                                    <Input
                                        id="qimage"
                                        name="image"
                                        type="file"
                                        accept="image/*"
                                    />
                                    <InputError message={errors.image} />
                                </div>
                            </div>

                            <TextAreaField
                                name="text"
                                label="Pertanyaan"
                                rows={3}
                                error={errors.text}
                                required
                            />

                            {needsOptions && (
                                <div className="space-y-2">
                                    <Label>Pilihan jawaban</Label>
                                    {[0, 1, 2, 3].map((index) => (
                                        <div
                                            key={index}
                                            className="flex items-center gap-3"
                                        >
                                            <Input
                                                name={`options[${index}][text]`}
                                                placeholder={`Pilihan ${String.fromCharCode(65 + index)}`}
                                            />
                                            <CheckboxField
                                                name={`options[${index}][is_correct]`}
                                                label="Benar"
                                            />
                                        </div>
                                    ))}
                                    <InputError message={errors.options} />
                                </div>
                            )}

                            <TextAreaField
                                name="explanation"
                                label="Pembahasan (ditampilkan setelah kuis selesai)"
                                rows={2}
                                error={errors.explanation}
                            />

                            <Button type="submit" disabled={processing}>
                                Tambah Soal
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

MentorQuizShow.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/mentor' },
            { title: 'Kuis', href: '/mentor/kuis' },
        ]}
    >
        {page}
    </AppLayout>
);
