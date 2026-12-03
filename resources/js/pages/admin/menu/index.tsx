import { Form, Head, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ChevronDown,
    ChevronUp,
    CornerDownRight,
    GripVertical,
    Lock,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { Flash } from '@/components/admin/flash';
import { PanelFormulir } from '@/components/admin/panel-formulir';
import {
    CheckboxField,
    SelectField,
    TextField,
} from '@/components/admin/resource-field';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import InputError from '@/components/input-error';
import { hapus, perbarui } from '@/lib/kirim';
import { layout, surface, text } from '@/lib/theme';
import { destroy, reorder, store, update } from '@/routes/admin/menu';

interface MenuLink {
    id: number;
    location: string;
    parentId: number | null;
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
    supportsNesting: boolean;
}

/** Jarak antar urutan. Sepuluh, sama dengan yang ditanam seeder. */
const JARAK_URUTAN = 10;

/**
 * Menomori ulang satu kelompok bersaudara, untuk pembaruan optimis.
 *
 * Angkanya harus persis sama dengan yang ditulis controller, sebab
 * inilah yang terlihat staf selama permintaannya masih di jalan. Beda
 * sedikit saja, daftarnya melompat sekali lagi ketika jawaban server
 * tiba.
 */
function terapkanUrutan(semua: MenuLink[], ids: number[]): MenuLink[] {
    return semua.map((link) => {
        const posisi = ids.indexOf(link.id);

        return posisi === -1
            ? link
            : { ...link, sortOrder: (posisi + 1) * JARAK_URUTAN };
    });
}

/**
 * Memindahkan satu id ke posisi id lain, mengembalikan urutan barunya.
 *
 * Kosong bila tidak ada yang berubah — pemanggilnya memakai itu untuk
 * tidak mengirim permintaan sama sekali.
 */
function susunUlang(
    saudara: MenuLink[],
    dariId: number,
    keId: number,
): number[] {
    const dari = saudara.findIndex((satu) => satu.id === dariId);
    const ke = saudara.findIndex((satu) => satu.id === keId);

    if (dari === -1 || ke === -1 || dari === ke) {
        return [];
    }

    const urut = saudara.map((satu) => satu.id);
    const [pindah] = urut.splice(dari, 1);
    urut.splice(ke, 0, pindah);

    return urut;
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
    /** Tempat yang sedang dipilih di formulir, penentu daftar induknya. */
    const [tempatForm, setTempatForm] = useState<string>(locations[0].value);
    /** Tautan yang sedang diseret, berikut kelompok asalnya. */
    const [seret, setSeret] = useState<{ id: number; kelompok: string } | null>(
        null,
    );
    const [incaran, setIncaran] = useState<number | null>(null);

    /*
     * Galat penyusunan ulang diambil dari kantong galat global, bukan
     * dari <Form> mana pun — seretannya memang tidak melalui formulir.
     * Tanpa baris ini, kiriman yang ditolak hanya berbalik diam-diam ke
     * urutan lama dan staf menyangka seretannya tidak terbaca.
     */
    const { errors: galatHalaman } = usePage<{
        errors: Record<string, string>;
    }>().props;

    const closeAll = () => {
        setEditing(null);
        setCreating(null);
    };

    const bukaTambah = (tempat: string) => {
        setCreating(tempat);
        setEditing(null);
        setTempatForm(tempat);
    };

    const bukaUbah = (link: MenuLink) => {
        setEditing(link);
        setCreating(null);
        setTempatForm(link.location);
    };

    /*
     * Diurutkan di sini, bukan dipakai apa adanya dari server. Pembaruan
     * optimis hanya menulis ulang `sortOrder`; tanpa pengurutan di
     * klien, baris yang baru diseret tetap tergambar di tempat lamanya
     * sampai jawaban server tiba.
     */
    const berurut = useMemo(
        () =>
            [...links].sort((a, b) => a.sortOrder - b.sortOrder || a.id - b.id),
        [links],
    );

    const anakDari = (indukId: number) =>
        berurut.filter((link) => link.parentId === indukId);

    const simpanUrutan = (
        saudara: MenuLink[],
        dariId: number,
        keId: number,
    ) => {
        const ids = susunUlang(saudara, dariId, keId);

        if (ids.length === 0) {
            return;
        }

        perbarui(
            reorder().url,
            { ids },
            {
                preserveScroll: true,
                /*
                 * Dihitung dari prop `links` yang sedang tergambar, bukan
                 * dari argumen callback: argumen itu bertipe prop bersama
                 * sehingga `links` tidak dikenal di sana. Keduanya bernilai
                 * sama — Inertia menulis ulang prop halaman setiap kali satu
                 * pembaruan optimis diterapkan, jadi render berikutnya sudah
                 * membawa urutan terbaru.
                 */
                optimistic: () => ({
                    links: terapkanUrutan(links, ids),
                }),
            },
        );
    };

    const geser = (saudara: MenuLink[], id: number, arah: -1 | 1) => {
        const dari = saudara.findIndex((satu) => satu.id === id);
        const ke = dari + arah;

        if (dari === -1 || ke < 0 || ke >= saudara.length) {
            return;
        }

        simpanUrutan(saudara, id, saudara[ke].id);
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

    /** Item bawaan: label dan tujuannya milik sistem, tidak dapat diubah. */
    const bawaan = editing?.isSystem === true;

    const tempatTerpilih = locations.find((l) => l.value === tempatForm);

    /*
     * Tautan yang sudah menaungi submenu tidak boleh ikut diselipkan ke
     * dalam submenu lain — hasilnya tingkat ketiga, yang tidak punya
     * desain. Validasinya ada di server; pilihannya ditiadakan di sini
     * supaya staf tidak dikirim lebih dulu ke jalan buntu.
     */
    const editingPunyaAnak =
        editing !== null && anakDari(editing.id).length > 0;

    const indukOptions = [
        { value: '', label: 'Tidak — tautan ini berdiri sendiri' },
        ...berurut
            .filter(
                (link) =>
                    link.location === tempatForm &&
                    link.parentId === null &&
                    link.id !== editing?.id,
            )
            .map((link) => ({ value: String(link.id), label: link.label })),
    ];

    const bolehBersarang =
        tempatTerpilih?.supportsNesting === true && !editingPunyaAnak;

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
                        statis buatan Anda ke sana. Seret barisnya untuk
                        menyusun ulang.
                    </p>
                </div>

                <InputError message={galatHalaman.ids} />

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
                                        onChange={setTempatForm}
                                        error={errors.location}
                                    />

                                    {bolehBersarang ? (
                                        <SelectField
                                            name="parent_id"
                                            label="Letakkan di dalam submenu"
                                            defaultValue={
                                                editing?.parentId === null ||
                                                editing?.parentId === undefined
                                                    ? ''
                                                    : String(editing.parentId)
                                            }
                                            options={indukOptions}
                                            hint="Bila diisi, tautan ini menjadi isi submenu — dan tempatnya otomatis mengikuti induknya."
                                            error={errors.parent_id}
                                        />
                                    ) : (
                                        <>
                                            {/* Nilainya tetap dikirim. Tanpa
                                                ini, menyunting tautan yang
                                                sudah berada di dalam submenu
                                                akan mengeluarkannya dari sana
                                                diam-diam. */}
                                            <input
                                                type="hidden"
                                                name="parent_id"
                                                value={editing?.parentId ?? ''}
                                            />
                                            <p className={text.muted}>
                                                {editingPunyaAnak
                                                    ? 'Tautan ini menaungi submenu, jadi ia sendiri tidak dapat diletakkan di dalam submenu lain.'
                                                    : `${tempatTerpilih?.label ?? 'Tempat ini'} digambar sebagai daftar rata, jadi tidak menerima submenu.`}
                                            </p>
                                        </>
                                    )}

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
                                                tempatnya, induknya, urutannya,
                                                dan apakah ia ditampilkan.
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
                                            hint="Biasanya tidak perlu disentuh — urutannya lebih mudah diatur dengan menyeret barisnya."
                                        />
                                        <CheckboxField
                                            name="is_published"
                                            label="Tampilkan di situs"
                                            defaultChecked={
                                                editing?.isPublished ?? true
                                            }
                                        />
                                    </div>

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
                    const induk = berurut.filter(
                        (link) =>
                            link.location === location.value &&
                            link.parentId === null,
                    );

                    /*
                     * Baris tautan, lengkap dengan seretan dan tombol geser.
                     *
                     * Tombol naik/turun bukan hiasan di samping seretan:
                     * HTML5 drag-and-drop tidak berjalan sama sekali di layar
                     * sentuh dan tidak dapat dijangkau papan ketik. Tanpa
                     * keduanya, menyusun menu dari tablet mustahil.
                     */
                    const baris = (link: MenuLink, saudara: MenuLink[]) => {
                        const kelompok = `${link.location}:${link.parentId ?? 'atas'}`;
                        const posisi = saudara.findIndex(
                            (satu) => satu.id === link.id,
                        );
                        const sedangDiincar =
                            incaran === link.id &&
                            seret !== null &&
                            seret.kelompok === kelompok &&
                            seret.id !== link.id;

                        return (
                            <li
                                key={link.id}
                                draggable
                                onDragStart={() =>
                                    setSeret({ id: link.id, kelompok })
                                }
                                onDragEnd={() => {
                                    setSeret(null);
                                    setIncaran(null);
                                }}
                                onDragOver={(peristiwa) => {
                                    /*
                                     * Hanya di antara saudara sekandung.
                                     * Tanpa penjagaan ini, menjatuhkan baris
                                     * ke kelompok lain mengirim id campuran
                                     * — ditolak server, dan di layar tampak
                                     * seperti seretan yang tidak terbaca.
                                     */
                                    if (
                                        seret === null ||
                                        seret.kelompok !== kelompok
                                    ) {
                                        return;
                                    }

                                    peristiwa.preventDefault();
                                    setIncaran(link.id);
                                }}
                                onDrop={(peristiwa) => {
                                    peristiwa.preventDefault();

                                    if (
                                        seret !== null &&
                                        seret.kelompok === kelompok
                                    ) {
                                        simpanUrutan(
                                            saudara,
                                            seret.id,
                                            link.id,
                                        );
                                    }

                                    setSeret(null);
                                    setIncaran(null);
                                }}
                                className={`flex flex-wrap items-center gap-3 py-3 ${
                                    sedangDiincar ? 'bg-ds-blue-50' : ''
                                } ${seret?.id === link.id ? 'opacity-50' : ''}`}
                            >
                                <GripVertical
                                    className="size-4 shrink-0 cursor-grab text-ds-ink-faint"
                                    aria-hidden
                                />

                                <div className="flex shrink-0 flex-col">
                                    <button
                                        type="button"
                                        onClick={() =>
                                            geser(saudara, link.id, -1)
                                        }
                                        disabled={posisi === 0}
                                        aria-label={`Naikkan ${link.label}`}
                                        className="rounded px-1 text-ds-ink-soft transition-colors hover:bg-ds-blue-50 hover:text-ds-blue-600 disabled:opacity-30"
                                    >
                                        <ChevronUp
                                            className="size-3.5"
                                            aria-hidden
                                        />
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            geser(saudara, link.id, 1)
                                        }
                                        disabled={posisi === saudara.length - 1}
                                        aria-label={`Turunkan ${link.label}`}
                                        className="rounded px-1 text-ds-ink-soft transition-colors hover:bg-ds-blue-50 hover:text-ds-blue-600 disabled:opacity-30"
                                    >
                                        <ChevronDown
                                            className="size-3.5"
                                            aria-hidden
                                        />
                                    </button>
                                </div>

                                <div className="min-w-0 flex-1">
                                    <p className="flex items-center gap-2 font-medium">
                                        {link.parentId !== null && (
                                            <CornerDownRight
                                                className="size-3.5 shrink-0 text-ds-ink-faint"
                                                aria-label="Isi submenu"
                                            />
                                        )}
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
                                                className="size-3.5 shrink-0"
                                                aria-hidden
                                            />
                                            Tujuannya tidak dapat dibuka —
                                            halaman atau alamatnya sudah tidak
                                            ada.{' '}
                                            {anakDari(link.id).length > 0
                                                ? 'Isi submenunya tetap tampil, tetapi namanya sendiri tidak dapat diklik.'
                                                : 'Tautan ini disembunyikan dari situs.'}
                                        </p>
                                    ) : (
                                        <p className={text.mono}>
                                            {link.pageTitle ?? link.target}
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
                                        onClick={() => bukaUbah(link)}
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
                                                    hapus(destroy(link.id).url);
                                                }
                                            }}
                                            className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-rose-600 transition-colors hover:bg-rose-50"
                                        >
                                            Hapus
                                        </button>
                                    )}
                                </div>
                            </li>
                        );
                    };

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
                                    onClick={() => bukaTambah(location.value)}
                                >
                                    Tambah tautan
                                </Button>
                            </div>

                            {induk.length === 0 ? (
                                <p className={`mt-4 ${text.muted}`}>
                                    Belum ada tautan di tempat ini.
                                </p>
                            ) : (
                                <ul className="mt-4 divide-y divide-ds-line">
                                    {induk.map((link) => {
                                        const anak = anakDari(link.id);

                                        return (
                                            <li key={link.id}>
                                                <ul>{baris(link, induk)}</ul>

                                                {anak.length > 0 && (
                                                    <ul className="mb-2 ml-7 divide-y divide-ds-line border-l border-ds-line pl-4">
                                                        {anak.map((satu) =>
                                                            baris(satu, anak),
                                                        )}
                                                    </ul>
                                                )}
                                            </li>
                                        );
                                    })}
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
