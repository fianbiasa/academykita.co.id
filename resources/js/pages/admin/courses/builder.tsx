import { Form, Head, Link, router } from '@inertiajs/react';
import {
    ChevronDown,
    ChevronUp,
    GripVertical,
    Plus,
    Trash2,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { Flash } from '@/components/admin/flash';
import {
    LessonForm,
    type LessonData,
    type LessonOption,
} from '@/components/admin/lesson-form';
import { TextField } from '@/components/admin/resource-field';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { destroy as destroyLesson } from '@/routes/admin/lessons';
import {
    destroy as destroyModule,
    store as storeModule,
} from '@/routes/admin/modules';
import { edit, reorder } from '@/routes/admin/courses';

interface ModuleData {
    id: number;
    title: string;
    summary: string | null;
    lessons: LessonData[];
}

interface Props {
    course: {
        id: number;
        title: string;
        isPublished: boolean;
        requiresSequential: boolean;
    };
    modules: ModuleData[];
    lessonTypes: LessonOption[];
    videoProviders: LessonOption[];
}

/** Memindahkan satu elemen di dalam daftar tanpa mengubah aslinya. */
function move<T>(list: T[], from: number, to: number): T[] {
    if (to < 0 || to >= list.length) {
        return list;
    }

    const next = [...list];
    const [item] = next.splice(from, 1);
    next.splice(to, 0, item);

    return next;
}

export default function CourseBuilder({
    course,
    modules,
    lessonTypes,
    videoProviders,
}: Props) {
    const [order, setOrder] = useState<ModuleData[]>(modules);
    const [dirty, setDirty] = useState(false);
    const [adding, setAdding] = useState<number | null>(null);
    const [editingLesson, setEditingLesson] = useState<number | null>(null);
    const [drag, setDrag] = useState<{
        module: number;
        lesson: number | null;
    } | null>(null);

    /*
     * Menambah atau menghapus modul dan pelajaran adalah kunjungan Inertia
     * biasa, sehingga prop `modules` datang dengan isi baru. Tanpa
     * penyelarasan ini, salinan kerja di atas tetap memuat barang yang baru
     * saja dihapus — halaman terlihat tidak berubah, lalu menyimpan urutan
     * mengirimkan id yang sudah tidak ada.
     *
     * Perubahan urutan yang belum disimpan ikut hilang, dan memang
     * seharusnya begitu: susunannya kini berbeda dari yang ada di layar.
     * Peringatan "belum disimpan" di bawah yang mengingatkan lebih dulu.
     */
    useEffect(() => {
        setOrder(modules);
        setDirty(false);
    }, [modules]);

    /*
     * Perubahan urutan selalu dihitung dari keadaan sebelumnya, bukan dari
     * `order` yang tertangkap closure render. Dua penekanan tombol yang
     * jatuh pada tick yang sama — mudah terjadi pada klik cepat — akan
     * sama-sama membaca keadaan lama, dan yang terakhir menimpa yang
     * pertama tanpa jejak apa pun di layar.
     */
    const apply = (updater: (prev: ModuleData[]) => ModuleData[]) => {
        setOrder(updater);
        setDirty(true);
    };

    const moveModule = (from: number, to: number) =>
        apply((prev) => move(prev, from, to));

    const moveLesson = (
        fromModule: number,
        fromLesson: number,
        toModule: number,
        toLesson: number,
    ) =>
        apply((prev) => {
            const next = prev.map((module) => ({
                ...module,
                lessons: [...module.lessons],
            }));
            const [item] = next[fromModule].lessons.splice(fromLesson, 1);

            if (item === undefined) {
                return prev;
            }

            next[toModule].lessons.splice(toLesson, 0, item);

            return next;
        });

    const saveOrder = () =>
        router.put(
            reorder(course.id).url,
            {
                modules: order.map((module) => ({
                    id: module.id,
                    lessons: module.lessons.map((lesson) => lesson.id),
                })),
            },
            { preserveScroll: true, onSuccess: () => setDirty(false) },
        );

    return (
        <>
            <Head title={`Susun ${course.title}`} />

            <div className="flex flex-col gap-6 p-4">
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-semibold">
                            {course.title}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {order.length} modul ·{' '}
                            {order.reduce((n, m) => n + m.lessons.length, 0)}{' '}
                            pelajaran
                            {course.requiresSequential &&
                                ' · harus diselesaikan berurutan'}
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Button asChild variant="outline">
                            <Link href={edit(course.id)}>Ubah Detail</Link>
                        </Button>
                        <Button onClick={saveOrder} disabled={!dirty}>
                            {dirty ? 'Simpan Urutan' : 'Urutan Tersimpan'}
                        </Button>
                    </div>
                </div>

                {dirty && (
                    <p className="rounded-md bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                        Urutan diubah tapi belum disimpan. Menutup halaman
                        sekarang membuang perubahannya.
                    </p>
                )}

                <div className="space-y-4">
                    {order.map((module, moduleIndex) => (
                        <section
                            key={module.id}
                            draggable
                            onDragStart={() =>
                                setDrag({ module: moduleIndex, lesson: null })
                            }
                            onDragOver={(event) => event.preventDefault()}
                            onDrop={() => {
                                if (!drag) return;
                                if (drag.lesson === null) {
                                    moveModule(drag.module, moduleIndex);
                                } else {
                                    moveLesson(
                                        drag.module,
                                        drag.lesson,
                                        moduleIndex,
                                        order[moduleIndex].lessons.length,
                                    );
                                }
                                setDrag(null);
                            }}
                            className="rounded-xl border"
                        >
                            <header className="flex flex-wrap items-center gap-3 border-b px-4 py-3">
                                <GripVertical
                                    className="size-4 cursor-grab text-muted-foreground"
                                    aria-hidden
                                />
                                <h2 className="flex-1 text-sm font-semibold">
                                    {module.title}
                                </h2>

                                <div className="flex items-center gap-1">
                                    <button
                                        type="button"
                                        aria-label={`Naikkan modul ${module.title}`}
                                        onClick={() =>
                                            moveModule(
                                                moduleIndex,
                                                moduleIndex - 1,
                                            )
                                        }
                                        disabled={moduleIndex === 0}
                                        className="rounded p-1 hover:bg-muted disabled:opacity-30"
                                    >
                                        <ChevronUp className="size-4" />
                                    </button>
                                    <button
                                        type="button"
                                        aria-label={`Turunkan modul ${module.title}`}
                                        onClick={() =>
                                            moveModule(
                                                moduleIndex,
                                                moduleIndex + 1,
                                            )
                                        }
                                        disabled={
                                            moduleIndex === order.length - 1
                                        }
                                        className="rounded p-1 hover:bg-muted disabled:opacity-30"
                                    >
                                        <ChevronDown className="size-4" />
                                    </button>
                                    <button
                                        type="button"
                                        aria-label={`Hapus modul ${module.title}`}
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    `Hapus modul "${module.title}" beserta ${module.lessons.length} pelajarannya?`,
                                                )
                                            ) {
                                                router.delete(
                                                    destroyModule(module.id)
                                                        .url,
                                                );
                                            }
                                        }}
                                        className="rounded p-1 text-rose-600 hover:bg-muted"
                                    >
                                        <Trash2 className="size-4" />
                                    </button>
                                </div>
                            </header>

                            <ul className="divide-y">
                                {module.lessons.map((lesson, lessonIndex) => (
                                    <li
                                        key={lesson.id}
                                        draggable
                                        onDragStart={(event) => {
                                            event.stopPropagation();
                                            setDrag({
                                                module: moduleIndex,
                                                lesson: lessonIndex,
                                            });
                                        }}
                                        onDragOver={(event) =>
                                            event.preventDefault()
                                        }
                                        onDrop={(event) => {
                                            event.stopPropagation();
                                            if (!drag || drag.lesson === null)
                                                return;
                                            moveLesson(
                                                drag.module,
                                                drag.lesson,
                                                moduleIndex,
                                                lessonIndex,
                                            );
                                            setDrag(null);
                                        }}
                                        className="px-4 py-2.5"
                                    >
                                        <div className="flex flex-wrap items-center gap-3">
                                            <GripVertical
                                                className="size-3.5 cursor-grab text-muted-foreground"
                                                aria-hidden
                                            />
                                            <span className="flex-1 text-sm">
                                                {lesson.title}
                                                <span className="ml-2 text-xs text-muted-foreground">
                                                    {lesson.type}
                                                    {lesson.isPreview &&
                                                        ' · pratinjau'}
                                                </span>
                                            </span>

                                            <button
                                                type="button"
                                                aria-label={`Naikkan ${lesson.title}`}
                                                onClick={() =>
                                                    moveLesson(
                                                        moduleIndex,
                                                        lessonIndex,
                                                        moduleIndex,
                                                        lessonIndex - 1,
                                                    )
                                                }
                                                disabled={lessonIndex === 0}
                                                className="rounded p-1 hover:bg-muted disabled:opacity-30"
                                            >
                                                <ChevronUp className="size-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                aria-label={`Turunkan ${lesson.title}`}
                                                onClick={() =>
                                                    moveLesson(
                                                        moduleIndex,
                                                        lessonIndex,
                                                        moduleIndex,
                                                        lessonIndex + 1,
                                                    )
                                                }
                                                disabled={
                                                    lessonIndex ===
                                                    module.lessons.length - 1
                                                }
                                                className="rounded p-1 hover:bg-muted disabled:opacity-30"
                                            >
                                                <ChevronDown className="size-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setEditingLesson(
                                                        editingLesson ===
                                                            lesson.id
                                                            ? null
                                                            : lesson.id,
                                                    )
                                                }
                                                className="text-xs hover:underline"
                                            >
                                                Ubah
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => {
                                                    if (
                                                        confirm(
                                                            `Hapus pelajaran "${lesson.title}"?`,
                                                        )
                                                    ) {
                                                        router.delete(
                                                            destroyLesson(
                                                                lesson.id,
                                                            ).url,
                                                        );
                                                    }
                                                }}
                                                className="text-xs text-rose-600 hover:underline"
                                            >
                                                Hapus
                                            </button>
                                        </div>

                                        {editingLesson === lesson.id && (
                                            <div className="mt-3">
                                                <LessonForm
                                                    moduleId={module.id}
                                                    lesson={lesson}
                                                    lessonTypes={lessonTypes}
                                                    videoProviders={
                                                        videoProviders
                                                    }
                                                    onDone={() =>
                                                        setEditingLesson(null)
                                                    }
                                                />
                                            </div>
                                        )}
                                    </li>
                                ))}
                            </ul>

                            <div className="px-4 py-3">
                                {adding === module.id ? (
                                    <LessonForm
                                        moduleId={module.id}
                                        lesson={null}
                                        lessonTypes={lessonTypes}
                                        videoProviders={videoProviders}
                                        onDone={() => setAdding(null)}
                                    />
                                ) : (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        onClick={() => setAdding(module.id)}
                                    >
                                        <Plus className="size-3.5" />
                                        Tambah Pelajaran
                                    </Button>
                                )}
                            </div>
                        </section>
                    ))}
                </div>

                <Form
                    {...storeModule.form(course.id)}
                    className="flex max-w-xl items-end gap-3 rounded-xl border p-4"
                    resetOnSuccess
                >
                    {({ processing, errors }) => (
                        <>
                            <TextField
                                name="title"
                                label="Modul baru"
                                error={errors.title}
                                className="flex-1"
                                required
                            />
                            <Button type="submit" disabled={processing}>
                                Tambah Modul
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CourseBuilder.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Kelas Online', href: '/admin/kelas' },
        ]}
    >
        {page}
    </AppLayout>
);
