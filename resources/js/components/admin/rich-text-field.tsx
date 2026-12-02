import { useHttp } from '@inertiajs/react';
import Image from '@tiptap/extension-image';
import { EditorContent, useEditor, useEditorState } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import {
    Bold,
    Captions,
    Heading2,
    Heading3,
    ImagePlus,
    Italic,
    Link as LinkIcon,
    List,
    ListOrdered,
    Quote,
    Redo2,
    Strikethrough,
    Undo2,
} from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { image as unggahGambar } from '@/routes/admin/editor';

/**
 * Editor kaya untuk kolom yang isinya dirender sebagai HTML.
 *
 * Sebelum ini, staf mengetik HTML mentah ke dalam <textarea> — satu tanda
 * kurung sudut yang salah ketik sudah cukup merusak tata letak halaman
 * publik, dan tidak ada cara melihat hasilnya sebelum menyimpan.
 *
 * Nilainya tetap dikirim lewat <input type="hidden">, bukan lewat state
 * React, supaya komponen ini dapat dipakai di dalam <Form> Inertia persis
 * seperti TextAreaField yang digantikannya — tanpa satu pun formulir perlu
 * diubah cara kerjanya.
 *
 * Tombol yang tersedia sengaja terbatas pada apa yang diizinkan pembersih
 * di sisi server (Platform\Services\AllowlistHtmlSanitizer). Menyediakan
 * tombol yang hasilnya dibuang saat menyimpan hanya membuat staf mengira
 * pekerjaannya hilang.
 */
export function RichTextField({
    name,
    label,
    error,
    required,
    defaultValue,
    className,
}: {
    name: string;
    label: string;
    error?: string;
    required?: boolean;
    defaultValue?: string | null;
    className?: string;
}) {
    const pemilihBerkas = useRef<HTMLInputElement>(null);

    /*
        Isi yang dikirim dipegang di sini, BUKAN dibaca dari cuplikan
        useEditorState.

        Cuplikan pertama diambil sebelum tampilan ProseMirror terbentuk
        (`immediatelyRender: false`), sehingga getHTML() masih kosong —
        dan karena memasang isi awal tidak menimbulkan transaksi apa pun,
        cuplikan kosong itu tidak pernah diperbarui. Akibatnya kolom
        tersembunyi terkirim kosong selama penyuntingnya tidak disentuh:
        membuka formulir ubah, mengisi kolom lain, lalu menyimpan akan
        MENGHAPUS tulisan yang sudah ada tanpa pesan apa pun.

        Disemai dari `defaultValue` supaya benar sejak render pertama,
        lalu disusulkan lewat onUpdate yang berjalan pada setiap
        perubahan dokumen — termasuk gambar yang disisipkan.
    */
    const [isi, setIsi] = useState(defaultValue ?? '');

    /*
        Unggahan berjalan sebagai permintaan HTTP biasa, bukan kunjungan
        Inertia: jawabannya JSON berisi alamat berkas, dan halamannya tidak
        boleh berpindah di tengah penyuntingan.
    */
    const http = useHttp<
        { gambar: File | null },
        { url: string; width: number | null; height: number | null }
    >({ gambar: null });
    const { setData, post, processing, errors: galatUnggah } = http;

    /*
        Dipegang lewat ref karena dipanggil juga dari handlePaste dan
        handleDrop milik ProseMirror, yang menerima penutupnya saat editor
        dibuat — bukan saat render terakhir.
    */
    const unggahRef = useRef<(berkas: File) => void>(() => {});

    const editor = useEditor({
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3] },
                link: {
                    openOnClick: false,
                    autolink: true,
                    protocols: ['http', 'https', 'mailto'],
                },
            }),
            /*
                `allowBase64` sengaja dibiarkan mati. Tanpa itu, menempel
                tangkapan layar menanamkan berkasnya sebagai teks base64 di
                dalam kolom HTML — satu gambar 2 MB menjadi ~2,7 juta huruf
                di dalam satu baris basis data. Berkas yang ditempel
                diunggah lewat handlePaste di bawah, persis seperti yang
                dipilih dari tombol.
            */
            Image.configure({
                HTMLAttributes: { loading: 'lazy' },
            }),
        ],
        content: defaultValue ?? '',
        editorProps: {
            attributes: {
                /*
                    Atribut dipasang di sini, bukan di <EditorContent>, karena
                    EditorContent hanya membungkus area ketiknya. Yang dibaca
                    pembaca layar adalah elemen contenteditable di dalamnya,
                    dan hanya atribut di objek inilah yang sampai ke sana.
                */
                id: `${name}-editor`,
                role: 'textbox',
                'aria-label': label,
                'aria-multiline': 'true',
                'aria-required': required ? 'true' : 'false',
                class: 'prose prose-sm max-w-none min-h-56 px-3 py-2 focus:outline-none',
            },
            handlePaste: (_tampilan, peristiwa) =>
                tanganiBerkas(peristiwa.clipboardData?.files, unggahRef),
            handleDrop: (_tampilan, peristiwa) =>
                tanganiBerkas(
                    (peristiwa as DragEvent).dataTransfer?.files,
                    unggahRef,
                ),
        },
        onUpdate: ({ editor: ed }) => setIsi(ed.getHTML()),
        // Dirender di klien saja; SSR tidak aktif di aplikasi ini.
        immediatelyRender: false,
    });

    /*
        Seluruh nilai yang dibaca saat render diambil lewat useEditorState,
        bukan dengan memanggil editor.getHTML() / editor.isActive() langsung.
        Proyek ini menyalakan React Compiler (vite.config.ts), dan rujukan
        `editor` tidak pernah berganti identitas — jadi pemanggilan langsung
        akan dihafal pada nilai render pertama: isi tersembunyi berhenti di
        teks awal dan tombol-tombolnya tidak pernah menyala. useEditorState
        berlangganan ke transaksi editor sehingga menghasilkan cuplikan baru
        setiap kali isinya berubah.
    */
    const cuplikan = useEditorState({
        editor,
        selector: ({ editor: ed }) => ({
            tebal: ed?.isActive('bold') ?? false,
            miring: ed?.isActive('italic') ?? false,
            coret: ed?.isActive('strike') ?? false,
            judulBesar: ed?.isActive('heading', { level: 2 }) ?? false,
            judulKecil: ed?.isActive('heading', { level: 3 }) ?? false,
            daftarTitik: ed?.isActive('bulletList') ?? false,
            daftarNomor: ed?.isActive('orderedList') ?? false,
            kutipan: ed?.isActive('blockquote') ?? false,
            tautan: ed?.isActive('link') ?? false,
            gambar: ed?.isActive('image') ?? false,
            teksAlternatif: (ed?.getAttributes('image').alt as string) ?? '',
        }),
    });

    const tambahTautan = useCallback(() => {
        if (!editor) {
            return;
        }

        const sekarang = editor.getAttributes('link').href as
            | string
            | undefined;
        const url = window.prompt('Alamat tautan', sekarang ?? 'https://');

        if (url === null) {
            return;
        }

        if (url === '') {
            editor.chain().focus().extendMarkRange('link').unsetLink().run();

            return;
        }

        editor
            .chain()
            .focus()
            .extendMarkRange('link')
            .setLink({ href: url })
            .run();
    }, [editor]);

    const sisipkanGambar = useCallback(
        (berkas: File) => {
            setData('gambar', berkas);

            void post(unggahGambar.url(), {
                onSuccess: (jawaban) => {
                    /*
                        Disisipkan dengan alt kosong, tanpa menanyakan apa
                        pun. Jendela prompt yang muncul sendiri satu detik
                        setelah menempel gambar akan mengagetkan — dan bila
                        beberapa gambar ditempel sekaligus, prompt-nya
                        mengantre. Teks alternatifnya diisi lewat tombol
                        tersendiri yang menyala begitu gambarnya dipilih,
                        sehingga juga dapat diperbaiki belakangan.
                    */
                    editor
                        ?.chain()
                        .focus()
                        .setImage({
                            src: jawaban.url,
                            alt: '',
                            ...(jawaban.width && jawaban.height
                                ? {
                                      width: jawaban.width,
                                      height: jawaban.height,
                                  }
                                : {}),
                        })
                        .run();
                },
            });
        },
        [editor, post, setData],
    );

    /*
        Disalin lewat efek, bukan ditulis saat render: menulis ke ref di
        tengah render adalah efek samping yang tidak dijamin React. Tempel
        dan seret-lepas selalu terjadi setelah render pertama selesai, jadi
        penutup terbarunya sudah terpasang saat dipanggil.
    */
    useEffect(() => {
        unggahRef.current = sisipkanGambar;
    }, [sisipkanGambar]);

    const pilihGambar = useCallback(() => {
        pemilihBerkas.current?.click();
    }, []);

    const ubahTeksAlternatif = useCallback(() => {
        if (!editor) {
            return;
        }

        const sekarang = (editor.getAttributes('image').alt as string) ?? '';
        const teks = window.prompt(
            'Teks alternatif: jelaskan isi gambarnya untuk pembaca layar dan mesin pencari. Kosongkan bila gambarnya hanya hiasan.',
            sekarang,
        );

        if (teks === null) {
            return;
        }

        editor.chain().focus().updateAttributes('image', { alt: teks }).run();
    }, [editor]);

    if (!editor || !cuplikan) {
        return (
            <div className={`grid gap-1.5 ${className ?? ''}`}>
                <Label>{label}</Label>
                <div className="h-56 animate-pulse rounded-md border border-input bg-muted" />
            </div>
        );
    }

    return (
        <div className={`grid gap-1.5 ${className ?? ''}`}>
            <Label htmlFor={`${name}-editor`}>{label}</Label>

            <div className="overflow-hidden rounded-md border border-input focus-within:ring-[3px] focus-within:ring-ring/50">
                <div
                    role="toolbar"
                    aria-label={`Format ${label}`}
                    className="flex flex-wrap gap-0.5 border-b border-input bg-muted/40 p-1"
                >
                    <Tombol
                        aktif={cuplikan.tebal}
                        label="Tebal"
                        onClick={() =>
                            editor.chain().focus().toggleBold().run()
                        }
                    >
                        <Bold className="size-4" aria-hidden />
                    </Tombol>
                    <Tombol
                        aktif={cuplikan.miring}
                        label="Miring"
                        onClick={() =>
                            editor.chain().focus().toggleItalic().run()
                        }
                    >
                        <Italic className="size-4" aria-hidden />
                    </Tombol>
                    <Tombol
                        aktif={cuplikan.coret}
                        label="Coret"
                        onClick={() =>
                            editor.chain().focus().toggleStrike().run()
                        }
                    >
                        <Strikethrough className="size-4" aria-hidden />
                    </Tombol>

                    <span className="mx-1 w-px bg-border" aria-hidden />

                    <Tombol
                        aktif={cuplikan.judulBesar}
                        label="Judul besar"
                        onClick={() =>
                            editor
                                .chain()
                                .focus()
                                .toggleHeading({ level: 2 })
                                .run()
                        }
                    >
                        <Heading2 className="size-4" aria-hidden />
                    </Tombol>
                    <Tombol
                        aktif={cuplikan.judulKecil}
                        label="Judul kecil"
                        onClick={() =>
                            editor
                                .chain()
                                .focus()
                                .toggleHeading({ level: 3 })
                                .run()
                        }
                    >
                        <Heading3 className="size-4" aria-hidden />
                    </Tombol>

                    <span className="mx-1 w-px bg-border" aria-hidden />

                    <Tombol
                        aktif={cuplikan.daftarTitik}
                        label="Daftar titik"
                        onClick={() =>
                            editor.chain().focus().toggleBulletList().run()
                        }
                    >
                        <List className="size-4" aria-hidden />
                    </Tombol>
                    <Tombol
                        aktif={cuplikan.daftarNomor}
                        label="Daftar bernomor"
                        onClick={() =>
                            editor.chain().focus().toggleOrderedList().run()
                        }
                    >
                        <ListOrdered className="size-4" aria-hidden />
                    </Tombol>
                    <Tombol
                        aktif={cuplikan.kutipan}
                        label="Kutipan"
                        onClick={() =>
                            editor.chain().focus().toggleBlockquote().run()
                        }
                    >
                        <Quote className="size-4" aria-hidden />
                    </Tombol>
                    <Tombol
                        aktif={cuplikan.tautan}
                        label="Tautan"
                        onClick={tambahTautan}
                    >
                        <LinkIcon className="size-4" aria-hidden />
                    </Tombol>
                    <Tombol
                        label={
                            processing
                                ? 'Mengunggah gambar…'
                                : 'Sisipkan gambar'
                        }
                        onClick={pilihGambar}
                    >
                        <ImagePlus
                            className={
                                processing ? 'size-4 animate-pulse' : 'size-4'
                            }
                            aria-hidden
                        />
                    </Tombol>
                    {/*
                        Hanya muncul ketika sebuah gambar sedang dipilih.
                        Tombol mati yang selalu terlihat hanya menambah
                        barang di bilah alat tanpa memberi tahu kapan ia
                        berguna.
                    */}
                    {cuplikan.gambar && (
                        <Tombol
                            aktif={cuplikan.teksAlternatif !== ''}
                            label="Teks alternatif gambar"
                            onClick={ubahTeksAlternatif}
                        >
                            <Captions className="size-4" aria-hidden />
                        </Tombol>
                    )}

                    <span className="mx-1 w-px bg-border" aria-hidden />

                    <Tombol
                        label="Batalkan"
                        onClick={() => editor.chain().focus().undo().run()}
                    >
                        <Undo2 className="size-4" aria-hidden />
                    </Tombol>
                    <Tombol
                        label="Ulangi"
                        onClick={() => editor.chain().focus().redo().run()}
                    >
                        <Redo2 className="size-4" aria-hidden />
                    </Tombol>
                </div>

                <EditorContent editor={editor} />
            </div>

            {/*
                Pemilih berkas dipicu oleh tombol di bilah alat. Tidak
                memakai `name` apa pun: berkasnya dikirim sendiri lewat
                permintaan unggah, dan bila diberi nama ia akan ikut
                terkirim pada formulir penampungnya.
            */}
            <input
                ref={pemilihBerkas}
                type="file"
                accept="image/jpeg,image/png,image/webp"
                className="hidden"
                onChange={(peristiwa) => {
                    const berkas = peristiwa.target.files?.[0];

                    if (berkas) {
                        sisipkanGambar(berkas);
                    }

                    // Dikosongkan agar memilih berkas yang sama dua kali
                    // tetap memicu onChange.
                    peristiwa.target.value = '';
                }}
            />

            {/*
                Nilai dikirim lewat input tersembunyi. Kolom tersembunyi
                dikecualikan dari validasi bawaan peramban, jadi `required`
                tidak dipasang di sini — kolom wajib ditolak oleh aturan
                validasi di sisi server, dan pesannya kembali lewat
                InputError di bawah.
            */}
            <input
                type="hidden"
                name={name}
                value={isi === '<p></p>' ? '' : isi}
            />

            <InputError message={error} />
            <InputError message={galatUnggah.gambar} />
        </div>
    );
}

/**
 * Mengambil alih tempel dan seret-lepas ketika isinya berupa gambar.
 *
 * Mengembalikan true berarti ProseMirror tidak menangani peristiwanya
 * sendiri — itulah yang mencegah berkasnya tertanam sebagai base64.
 * Teks dan markup yang ditempel tetap ditangani ProseMirror seperti biasa.
 */
function tanganiBerkas(
    berkasBerkas: FileList | null | undefined,
    unggahRef: { current: (berkas: File) => void },
): boolean {
    const gambar = Array.from(berkasBerkas ?? []).filter((berkas) =>
        berkas.type.startsWith('image/'),
    );

    if (gambar.length === 0) {
        return false;
    }

    gambar.forEach((berkas) => unggahRef.current(berkas));

    return true;
}

function Tombol({
    children,
    label,
    aktif,
    onClick,
}: {
    children: React.ReactNode;
    label: string;
    aktif?: boolean;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            title={label}
            aria-label={label}
            aria-pressed={aktif ?? false}
            className={
                aktif
                    ? 'rounded bg-kita-navy-900 p-1.5 text-white'
                    : 'rounded p-1.5 text-kita-navy-700 hover:bg-kita-navy-100'
            }
        >
            {children}
        </button>
    );
}
