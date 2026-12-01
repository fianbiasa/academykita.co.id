import { Form, Head, Link } from '@inertiajs/react';
import { mediaUrl } from '@/lib/media';
import { ImageHint } from '@/components/admin/image-hint';
import { useState } from 'react';
import { RichTextField } from '@/components/admin/rich-text-field';
import { Flash } from '@/components/admin/flash';
import { CheckboxField } from '@/components/admin/resource-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { index, store, update } from '@/routes/admin/posts';
import { layout, surface, text } from '@/lib/theme';
import { Input } from '@/components/ui/input';

interface Post {
    id: number;
    post_category_id: number | null;
    title: string;
    slug: string;
    type: string;
    video_url: string | null;
    excerpt: string | null;
    content: string;
    status: string;
    published_at: string | null;
    reading_minutes: number | null;
    meta_title: string | null;
    meta_description: string | null;
    is_featured: boolean;
    tags: number[];
    cover_path: string | null;
}

interface Props {
    post: Post | null;
    categories: { id: number; name: string }[];
    availableTags: { id: number; name: string }[];
    statuses: { value: string; label: string }[];
}

export default function PostForm({
    post,
    categories,
    availableTags,
    statuses,
}: Props) {
    const editing = post !== null;
    const [jenis, setJenis] = useState<string>(post?.type ?? 'text');

    return (
        <>
            <Head title={editing ? `Ubah ${post.title}` : 'Tulis Artikel'} />

            <div className={`${layout.page}`}>
                <Flash />

                <h1 className={`${text.pageTitle}`}>
                    {editing ? 'Ubah Artikel' : 'Tulis Artikel'}
                </h1>

                <Form
                    {...(editing ? update.form(post.id) : store.form())}
                    className="max-w-3xl space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <div className="grid gap-1.5">
                                    <Label htmlFor="title">Judul</Label>
                                    <Input
                                        id="title"
                                        name="title"
                                        defaultValue={post?.title ?? ''}
                                        required
                                    />
                                    <InputError message={errors.title} />
                                </div>

                                {/*
                                    Jenis artikel menentukan bentuk
                                    halamannya. Artikel video menaruh
                                    pemutarnya lebih dulu dan teksnya
                                    menjadi keterangan.
                                */}
                                <div className="grid gap-1.5">
                                    <Label htmlFor="type">Jenis artikel</Label>
                                    <select
                                        id="type"
                                        name="type"
                                        value={jenis}
                                        onChange={(e) =>
                                            setJenis(e.target.value)
                                        }
                                        className="h-10 rounded-md border border-input bg-transparent px-3 text-sm"
                                    >
                                        <option value="text">
                                            Artikel Teks
                                        </option>
                                        <option value="video">
                                            Artikel Video
                                        </option>
                                    </select>
                                    <InputError message={errors.type} />
                                </div>

                                {jenis === 'video' && (
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="video_url">
                                            Tautan video
                                        </Label>
                                        <Input
                                            id="video_url"
                                            name="video_url"
                                            defaultValue={post?.video_url ?? ''}
                                            placeholder="https://youtu.be/… atau https://drive.google.com/file/d/…"
                                            required
                                        />
                                        <p className="text-xs text-ds-ink-faint">
                                            Tempel tautan dari bilah alamat
                                            peramban. YouTube atau Google Drive.
                                        </p>
                                        <InputError
                                            message={errors.video_url}
                                        />
                                    </div>
                                )}

                                <div className="grid gap-1.5">
                                    <Label htmlFor="slug">Slug URL</Label>
                                    <Input
                                        id="slug"
                                        name="slug"
                                        defaultValue={post?.slug ?? ''}
                                        required
                                    />
                                    <InputError message={errors.slug} />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="excerpt">Ringkasan</Label>
                                    <textarea
                                        id="excerpt"
                                        name="excerpt"
                                        rows={2}
                                        defaultValue={post?.excerpt ?? ''}
                                        className="rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                    />
                                    <InputError message={errors.excerpt} />
                                </div>

                                <RichTextField
                                    name="content"
                                    label="Isi artikel"
                                    defaultValue={post?.content ?? ''}
                                    error={errors.content}
                                    required
                                />
                            </section>

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className="text-sm font-semibold">
                                    Publikasi
                                </h2>

                                <div className="grid gap-4 sm:grid-cols-3">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="post_category_id">
                                            Kategori
                                        </Label>
                                        <select
                                            id="post_category_id"
                                            name="post_category_id"
                                            defaultValue={
                                                post?.post_category_id ?? ''
                                            }
                                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                        >
                                            <option value="">
                                                Tanpa kategori
                                            </option>
                                            {categories.map((category) => (
                                                <option
                                                    key={category.id}
                                                    value={category.id}
                                                >
                                                    {category.name}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={errors.post_category_id}
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="status">Status</Label>
                                        <select
                                            id="status"
                                            name="status"
                                            defaultValue={
                                                post?.status ?? 'draft'
                                            }
                                            className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                        >
                                            {statuses.map((status) => (
                                                <option
                                                    key={status.value}
                                                    value={status.value}
                                                >
                                                    {status.label}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError message={errors.status} />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="published_at">
                                            Tanggal tayang
                                        </Label>
                                        <Input
                                            id="published_at"
                                            name="published_at"
                                            type="datetime-local"
                                            defaultValue={
                                                post?.published_at ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.published_at}
                                        />
                                    </div>
                                </div>

                                {availableTags.length > 0 && (
                                    <fieldset className="grid gap-2">
                                        <legend className="text-sm font-medium">
                                            Tag
                                        </legend>
                                        <div className="flex flex-wrap gap-3">
                                            {availableTags.map((tag) => (
                                                <label
                                                    key={tag.id}
                                                    className="flex items-center gap-1.5 text-sm"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        name="tags[]"
                                                        value={tag.id}
                                                        defaultChecked={post?.tags?.includes(
                                                            tag.id,
                                                        )}
                                                        className="size-4 rounded border-input"
                                                    />
                                                    {tag.name}
                                                </label>
                                            ))}
                                        </div>
                                    </fieldset>
                                )}

                                <div className="grid gap-1.5">
                                    <Label htmlFor="cover">Gambar sampul</Label>
                                    {post?.cover_path && (
                                        <img
                                            src={
                                                mediaUrl(post.cover_path) ?? ''
                                            }
                                            alt="Sampul saat ini"
                                            width={320}
                                            height={180}
                                            loading="lazy"
                                            className="aspect-video w-40 rounded-md object-cover"
                                        />
                                    )}
                                    <Input
                                        id="cover"
                                        name="cover"
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                    />
                                    <ImageHint
                                        lebar={1200}
                                        tinggi={630}
                                        maksMb={3}
                                        catatan="Gambar ini juga dipakai sebagai pratinjau saat tautan artikelnya dibagikan di WhatsApp dan media sosial."
                                    />
                                    <InputError message={errors.cover} />
                                </div>

                                <CheckboxField
                                    name="is_featured"
                                    label="Tampilkan sebagai artikel unggulan"
                                    defaultChecked={post?.is_featured}
                                />
                            </section>

                            <div className="flex gap-3">
                                <Button type="submit" disabled={processing}>
                                    {editing
                                        ? 'Simpan Perubahan'
                                        : 'Simpan Artikel'}
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={index()}>Batal</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

PostForm.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Artikel', href: '/admin/artikel' },
        ]}
    >
        {page}
    </AppLayout>
);
