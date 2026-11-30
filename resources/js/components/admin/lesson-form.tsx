import { Form } from '@inertiajs/react';
import {
    CheckboxField,
    SelectField,
    TextField,
} from '@/components/admin/resource-field';
import { RichTextField } from '@/components/admin/rich-text-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store } from '@/routes/admin/lessons';
import { update } from '@/routes/admin/lessons';
import { useState } from 'react';

export interface LessonOption {
    value: string;
    label: string;
}

export interface LessonData {
    id: number;
    title: string;
    slug: string;
    type: string;
    isPreview: boolean;
    durationSeconds: number | null;
}

/**
 * Kolom yang ditampilkan mengikuti tipe pelajaran.
 *
 * Tipe yang dipilih menentukan kolom mana yang wajib di sisi server juga,
 * sehingga menyembunyikan yang tidak relevan bukan sekadar kerapian —
 * kolom tersembunyi yang tetap terkirim akan dikosongkan controller.
 */
export function LessonForm({
    moduleId,
    lesson,
    lessonTypes,
    videoProviders,
    onDone,
}: {
    moduleId: number;
    lesson: LessonData | null;
    lessonTypes: LessonOption[];
    videoProviders: LessonOption[];
    onDone: () => void;
}) {
    const [type, setType] = useState(lesson?.type ?? 'text');
    const editing = lesson !== null;

    return (
        <Form
            {...(editing ? update.form(lesson.id) : store.form(moduleId))}
            onSuccess={onDone}
            className="space-y-4 rounded-lg border bg-muted/30 p-4"
        >
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <TextField
                            name="title"
                            label="Judul"
                            defaultValue={lesson?.title}
                            error={errors.title}
                            required
                        />
                        <TextField
                            name="slug"
                            label="Slug"
                            defaultValue={lesson?.slug}
                            error={errors.slug}
                            required
                        />
                        <div className="grid gap-1.5">
                            <Label htmlFor={`type-${moduleId}`}>Tipe</Label>
                            <select
                                id={`type-${moduleId}`}
                                name="type"
                                value={type}
                                onChange={(event) =>
                                    setType(event.target.value)
                                }
                                className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                            >
                                {lessonTypes.map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                            <InputError message={errors.type} />
                        </div>
                        <TextField
                            name="duration_seconds"
                            label="Durasi (detik)"
                            type="number"
                            min={1}
                            defaultValue={lesson?.durationSeconds}
                            error={errors.duration_seconds}
                        />
                    </div>

                    {type === 'text' && (
                        <RichTextField
                            name="content"
                            label="Isi pelajaran"
                            error={errors.content}
                        />
                    )}

                    {type === 'video' && (
                        <div className="grid gap-4 sm:grid-cols-2">
                            <SelectField
                                name="video_provider"
                                label="Penyedia video"
                                defaultValue="youtube"
                                options={videoProviders}
                                error={errors.video_provider}
                            />
                            <TextField
                                name="video_url"
                                label="Tautan video"
                                error={errors.video_url}
                            />
                        </div>
                    )}

                    {(type === 'link' || type === 'live') && (
                        <TextField
                            name="external_url"
                            label={
                                type === 'live'
                                    ? 'Tautan sesi langsung'
                                    : 'Tautan tujuan'
                            }
                            error={errors.external_url}
                        />
                    )}

                    {type === 'pdf' && (
                        <div className="grid gap-1.5">
                            <Label htmlFor={`attachment-${moduleId}`}>
                                Berkas PDF
                            </Label>
                            <Input
                                id={`attachment-${moduleId}`}
                                name="attachment"
                                type="file"
                                accept="application/pdf"
                            />
                            <InputError message={errors.attachment} />
                        </div>
                    )}

                    <CheckboxField
                        name="is_preview"
                        label="Dapat dilihat tanpa mendaftar (pratinjau)"
                        defaultChecked={lesson?.isPreview}
                    />

                    <div className="flex gap-2">
                        <Button type="submit" size="sm" disabled={processing}>
                            {editing ? 'Simpan' : 'Tambah Pelajaran'}
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="ghost"
                            onClick={onDone}
                        >
                            Batal
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
