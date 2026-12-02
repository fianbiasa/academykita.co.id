import { Form, Head, Link } from '@inertiajs/react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { SelectField, TextField } from '@/components/admin/resource-field';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { show, store } from '@/routes/mentor/quizzes';

interface Row {
    id: number;
    title: string;
    courseTitle: string | null;
    type: string;
    questionsCount: number;
    attemptsCount: number;
    isPublished: boolean;
}

export default function MentorQuizIndex({
    quizzes,
    courses,
    types,
}: {
    quizzes: Row[];
    courses: { id: number; title: string }[];
    types: { value: string; label: string }[];
}) {
    return (
        <>
            <Head title="Kuis" />

            <div className={layout.page}>
                <Flash />

                <div>
                    <h1 className={text.pageTitle}>Kuis</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Kuis latihan pada kelas online. Hasilnya ditampilkan
                        kepada peserta sebagai umpan balik, dan tidak
                        memengaruhi penyelesaian kelas maupun penerbitan
                        sertifikat.
                    </p>
                </div>

                <DataTable
                    rows={quizzes}
                    rowKey={(row) => row.id}
                    empty="Belum ada kuis. Buat di bawah."
                    columns={[
                        {
                            header: 'Judul',
                            cell: (row) => (
                                <Link
                                    href={show(row.id)}
                                    className="font-medium hover:underline"
                                >
                                    {row.title}
                                </Link>
                            ),
                        },
                        {
                            header: 'Kelas',
                            cell: (row) => row.courseTitle ?? '-',
                        },
                        { header: 'Tipe', cell: (row) => row.type },
                        { header: 'Soal', cell: (row) => row.questionsCount },
                        {
                            header: 'Percobaan',
                            cell: (row) => row.attemptsCount,
                        },
                        {
                            header: 'Status',
                            cell: (row) => (
                                <StatusBadge
                                    label={row.isPublished ? 'Terbit' : 'Draf'}
                                    tone={
                                        row.isPublished ? 'success' : 'neutral'
                                    }
                                />
                            ),
                        },
                    ]}
                />

                <Form
                    {...store.form()}
                    className={`${surface.card} p-5`}
                    resetOnSuccess
                >
                    {({ processing, errors }) => (
                        <div className="grid gap-4 sm:grid-cols-4">
                            <TextField
                                name="title"
                                label="Judul kuis"
                                error={errors.title}
                                required
                                className="sm:col-span-2"
                            />
                            <SelectField
                                name="course_id"
                                label="Kelas"
                                placeholder="Pilih kelas"
                                options={courses.map((c) => ({
                                    value: c.id,
                                    label: c.title,
                                }))}
                                error={errors.course_id}
                                required
                            />
                            <SelectField
                                name="type"
                                label="Tipe"
                                defaultValue="quiz"
                                options={types}
                                error={errors.type}
                            />
                            <input
                                type="hidden"
                                name="passing_score"
                                value="70"
                            />
                            <div className="sm:col-span-4">
                                <Button type="submit" disabled={processing}>
                                    Buat Kuis
                                </Button>
                            </div>
                        </div>
                    )}
                </Form>
            </div>
        </>
    );
}

MentorQuizIndex.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/mentor' },
            { title: 'Kuis', href: '/mentor/kuis' },
        ]}
    >
        {page}
    </AppLayout>
);
