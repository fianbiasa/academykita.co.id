import { Form, Head, Link } from '@inertiajs/react';
import { Flash } from '@/components/admin/flash';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { index, store, update } from '@/routes/admin/posts';

interface Post {
    id: number;
    post_category_id: number | null;
    title: string;
    slug: string;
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

    return (
        <>
            <Head title={editing ? `Ubah ${post.title}` : 'Tulis Artikel'} />

            <div className="flex flex-col gap-6 p-4">
                <Flash />

                <h1 className="text-xl font-semibold">
                    {editing ? 'Ubah Artikel' : 'Tulis Artikel'}
                </h1>

                <Form
                    {...(editing ? update.form(post.id) : store.form())}
                    className="max-w-3xl space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <section className="space-y-4 rounded-xl border p-5">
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

                                <div className="grid gap-1.5">
                                    <Label htmlFor="content">
                                        Isi artikel (HTML)
                                    </Label>
                                    <textarea
                                        id="content"
                                        name="content"
                                        rows={16}
                                        defaultValue={post?.content ?? ''}
                                        required
                                        className="rounded-md border border-input bg-transparent px-3 py-2 font-mono text-sm"
                                    />
                                    <InputError message={errors.content} />
                                </div>
                            </section>

                            <section className="space-y-4 rounded-xl border p-5">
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
                                            src={`/storage/${post.cover_path}`}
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
                                    <p className="text-xs text-muted-foreground">
                                        JPG, PNG, atau WebP. Maksimal 3 MB.
                                    </p>
                                    <InputError message={errors.cover} />
                                </div>

                                <label className="flex items-center gap-2 text-sm">
                                    <Checkbox
                                        name="is_featured"
                                        defaultChecked={post?.is_featured}
                                        value="1"
                                    />
                                    Tampilkan sebagai artikel unggulan
                                </label>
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
