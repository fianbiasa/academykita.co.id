import { Form, Head } from '@inertiajs/react';
import { AlertTriangle, Lock } from 'lucide-react';
import { useState } from 'react';
import { Flash } from '@/components/admin/flash';
import { PanelFormulir } from '@/components/admin/panel-formulir';
import {
    CheckboxField,
    SelectField,
    TextField,
} from '@/components/admin/resource-field';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { hapus } from '@/lib/kirim';
import { layout, surface, text } from '@/lib/theme';
import { destroy, store, update } from '@/routes/admin/menu';

interface MenuLink {
    id: number;
    location: string;
    label: string;
    labelEn: string | null;
    customLabel: string | null;
    translationKey: string | null;
    routeName: string | null;
    pageId: number | null;
    pageTitle: string | null;
    url: string | null;
    isSystem: boolean;
    isPublished: boolean;
    sortOrder: number;
    target: string | null;
}

interface Location {
    value: string;
    label: string;
    description: string;
}

export default function MenuIndex({
    locations,
    links,
    pages,
}: {
    locations: Location[];
    links: MenuLink[];
    pages: { id: number; title: string; slug: string }[];
}) {
    const [editing, setEditing] = useState<MenuLink | null>(null);
    const [creating, setCreating] = useState<string | null>(null);

    const closeAll = () => {
        setEditing(null);
        setCreating(null);
    };

    const pageOptions = [
        { value: '', label: 'Tidak menunjuk halaman statis' },
        ...pages.map((page) => ({
            value: String(page.id),
            label: page.title,
        })),
    ];

    const locationOptions = locations.map((l) => ({
        value: l.value,
        label: l.label,
    }));

    /** Item bawaan: hanya tempat, urutan, dan visibilitasnya yang dapat diubah. */
    const bawaan = editing?.isSystem === true;

    return (
        <>
            <Head title="Susunan Menu" />

            <div className={layout.page}>
                <Flash />

                <div>
                    <h1 className={text.pageTitle}>Susunan Menu Situs</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Mengatur tautan apa saja yang muncul di menu situs
                        publik dan urutannya — termasuk menempatkan halaman
                        statis buatan Anda ke sana.
                    </p>
                </div>

                {(creating !== null || editing) && (
                    <PanelFormulir
                        judul={
                            editing
                                ? `Ubah: ${editing.label}`
                                : 'Tambah Tautan Menu'
                        }
                        anakKunci={editing?.id ?? 'baru'}
                    >
                        <Form
                            key={editing?.id ?? 'baru'}
                            {...(editing
                                ? update.form(editing.id)
                                : store.form())}
                            resetOnSuccess={!editing}
                            onSuccess={closeAll}
                            className="mt-4 space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <SelectField
                                        name="location"
                                        label="Tempat menu"
                                        defaultValue={
                                            editing?.location ??
                                            creating ??
                                            locations[0].value
                                        }
                                        options={locationOptions}
                                        error={errors.location}
                                    />

                                    {bawaan ? (
                                        <div
                                            className={`${surface.inset} flex gap-3 p-4`}
                                        >
                                            <Lock
                                                className="mt-0.5 size-4 shrink-0 text-ds-ink-faint"
                                                aria-hidden
                                            />
                                            <p className={text.muted}>
                                                Ini tautan bawaan. Labelnya
                                                mengikuti bahasa situs dan
                                                tujuannya ditentukan sistem,
                                                jadi keduanya tidak dapat diubah
                                                di sini. Yang dapat Anda atur:
                                                tempatnya, urutannya, dan apakah
                                                ia ditampilkan.
                                            </p>
                                        </div>
                                    ) : (
                                        <>
                                            <div className="grid gap-4 sm:grid-cols-2">
                                                <TextField
                                                    name="label"
                                                    label="Label (Indonesia)"
                                                    defaultValue={
                                                        editing?.customLabel ??
                                                        ''
                                                    }
                                                    error={errors.label}
                                                    required
                                                />
                                                <TextField
                                                    name="label_en"
                                                    label="Label (Inggris)"
                                                    defaultValue={
                                                        editing?.labelEn ?? ''
                                                    }
                                                    error={errors.label_en}
                                                />
                                            </div>

                                            <p className={text.muted}>
                                                Pilih SALAH SATU tujuan: halaman
                                                statis, atau alamat bebas.
                                            </p>

                                            <div className="grid gap-4 sm:grid-cols-2">
                                                <SelectField
                                                    name="page_id"
                                                    label="Halaman statis"
                                                    defaultValue={
                                                        editing?.pageId ===
                                                            null ||
                                                        editing?.pageId ===
                                                            undefined
                                                            ? ''
                                                            : String(
                                                                  editing.pageId,
                                                              )
                                                    }
                                                    options={pageOptions}
                                                    error={errors.page_id}
                                                />
                                                <TextField
                                                    name="url"
                                                    label="Atau alamat (/fasilitas atau https://…)"
                                                    defaultValue={
                                                        editing?.url ?? ''
                                                    }
                                                    error={errors.url}
                                                />
                                            </div>
                                        </>
                                    )}

                                    <div className="flex flex-wrap items-end gap-6">
                                        <TextField
                                            name="sort_order"
                                            label="Urutan"
                                            type="number"
                                            min={0}
                                            defaultValue={
                                                editing?.sortOrder ?? 0
                                            }
                                            error={errors.sort_order}
                                        />
                                        <CheckboxField
                                            name="is_published"
                                            label="Tampilkan di situs"
                                            defaultChecked={
                                                editing?.isPublished ?? true
                                            }
                                        />
                                    </div>

                                    <p className={text.muted}>
                                        Urutan bawaan berjarak sepuluh (10, 20,
                                        30…). Untuk menyelipkan tautan di antara
                                        dua item, isi angka di antaranya —
                                        misalnya 25.
                                    </p>

                                    <div className="flex gap-3">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            {editing ? 'Simpan' : 'Tambah'}
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={closeAll}
                                        >
                                            Batal
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </PanelFormulir>
                )}

                {locations.map((location) => {
                    const isi = links.filter(
                        (link) => link.location === location.value,
                    );

                    return (
                        <div
                            key={location.value}
                            className={`${surface.card} p-5`}
                        >
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 className={text.sectionTitle}>
                                        {location.label}
                                    </h2>
                                    <p className={`mt-1 ${text.muted}`}>
                                        {location.description}
                                    </p>
                                </div>
                                <Button
                                    variant="outline"
                                    onClick={() => {
                                        setCreating(location.value);
                                        setEditing(null);
                                    }}
                                >
                                    Tambah tautan
                                </Button>
                            </div>

                            {isi.length === 0 ? (
                                <p className={`mt-4 ${text.muted}`}>
                                    Belum ada tautan di tempat ini.
                                </p>
                            ) : (
                                <ul className="mt-4 divide-y divide-ds-line">
                                    {isi.map((link) => (
                                        <li
                                            key={link.id}
                                            className="flex flex-wrap items-center gap-3 py-3"
                                        >
                                            <span
                                                className={`w-10 shrink-0 ${text.mono}`}
                                            >
                                                {link.sortOrder}
                                            </span>

                                            <div className="min-w-0 flex-1">
                                                <p className="flex items-center gap-2 font-medium">
                                                    {link.label}
                                                    {link.isSystem && (
                                                        <Lock
                                                            className="size-3.5 text-ds-ink-faint"
                                                            aria-label="Tautan bawaan"
                                                        />
                                                    )}
                                                </p>
                                                {link.target === null ? (
                                                    <p className="flex items-center gap-1.5 text-[13px] text-rose-600">
                                                        <AlertTriangle
                                                            className="size-3.5"
                                                            aria-hidden
                                                        />
                                                        Tujuannya tidak dapat
                                                        dibuka — halaman atau
                                                        alamatnya sudah tidak
                                                        ada. Tautan ini
                                                        disembunyikan dari
                                                        situs.
                                                    </p>
                                                ) : (
                                                    <p className={text.mono}>
                                                        {link.pageTitle ??
                                                            link.target}
                                                    </p>
                                                )}
                                            </div>

                                            <span
                                                className={
                                                    link.isPublished
                                                        ? 'text-[13px] text-emerald-600'
                                                        : `text-[13px] ${text.muted}`
                                                }
                                            >
                                                {link.isPublished
                                                    ? 'Tampil'
                                                    : 'Disembunyikan'}
                                            </span>

                                            <div className="flex gap-2">
                                                <button
                                                    type="button"
                                                    onClick={() => {
                                                        setEditing(link);
                                                        setCreating(null);
                                                    }}
                                                    className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-blue-600 transition-colors hover:bg-ds-blue-50"
                                                >
                                                    Ubah
                                                </button>
                                                {!link.isSystem && (
                                                    <button
                                                        type="button"
                                                        onClick={() => {
                                                            if (
                                                                confirm(
                                                                    `Hapus tautan "${link.label}" dari menu?`,
                                                                )
                                                            ) {
                                                                hapus(
                                                                    destroy(
                                                                        link.id,
                                                                    ).url,
                                                                );
                                                            }
                                                        }}
                                                        className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-rose-600 transition-colors hover:bg-rose-50"
                                                    >
                                                        Hapus
                                                    </button>
                                                )}
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    );
                })}
            </div>
        </>
    );
}

MenuIndex.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
