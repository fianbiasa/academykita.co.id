import { EditorContent, useEditor, useEditorState } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import {
    Bold,
    Heading2,
    Heading3,
    Italic,
    Link as LinkIcon,
    List,
    ListOrdered,
    Quote,
    Redo2,
    Strikethrough,
    Undo2,
} from 'lucide-react';
import { useCallback } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';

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
        },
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
            html: ed?.getHTML() ?? '',
            tebal: ed?.isActive('bold') ?? false,
            miring: ed?.isActive('italic') ?? false,
            coret: ed?.isActive('strike') ?? false,
            judulBesar: ed?.isActive('heading', { level: 2 }) ?? false,
            judulKecil: ed?.isActive('heading', { level: 3 }) ?? false,
            daftarTitik: ed?.isActive('bulletList') ?? false,
            daftarNomor: ed?.isActive('orderedList') ?? false,
            kutipan: ed?.isActive('blockquote') ?? false,
            tautan: ed?.isActive('link') ?? false,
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
                Nilai dikirim lewat input tersembunyi. Kolom tersembunyi
                dikecualikan dari validasi bawaan peramban, jadi `required`
                tidak dipasang di sini — kolom wajib ditolak oleh aturan
                validasi di sisi server, dan pesannya kembali lewat
                InputError di bawah.
            */}
            <input
                type="hidden"
                name={name}
                value={cuplikan.html === '<p></p>' ? '' : cuplikan.html}
            />

            <InputError message={error} />
        </div>
    );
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
