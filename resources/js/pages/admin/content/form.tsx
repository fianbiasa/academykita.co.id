import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { Flash } from '@/components/admin/flash';
import { ImageHint } from '@/components/admin/image-hint';
import InputError from '@/components/input-error';
import { CheckboxField } from '@/components/admin/resource-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { index, update } from '@/routes/admin/konten';
import { mediaUrl } from '@/lib/media';
import { layout, surface, text } from '@/lib/theme';

interface Pasangan {
    nilai: string;
    label: string;
}

interface Kolom {
    kunci: string;
    label: string;
    jenis: 'teks' | 'paragraf' | 'gambar' | 'daftar' | 'pasangan';
    bantuan?: string;
    rasio?: string;
}

interface Bagian {
    judul: string;
    catatan?: string;
    kolom: Kolom[];
}

interface Props {
    halaman: { slug: string; judul: string };
    bagian: Bagian[];
    nilai: Record<string, unknown>;
    bawaan: Record<string, unknown>;
    bawaanEn: Record<string, unknown>;
}

const TEXTAREA =
    'min-h-[80px] w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

function teks(nilai: unknown): string {
    return typeof nilai === 'string' ? nilai : '';
}

function daftar(nilai: unknown): string[] {
    return Array.isArray(nilai) ? (nilai as string[]) : [];
}

function pasangan(nilai: unknown): Pasangan[] {
    return Array.isArray(nilai) ? (nilai as Pasangan[]) : [];
}

/**
 * Baris berulang untuk daftar sederhana maupun daftar berpasangan.
 *
 * BERBEDA dari kolom teks tunggal: di sini bawaannya diisikan sebagai
 * NILAI, bukan placeholder.
 *
 * Alasannya ditemukan saat mencobanya sendiri. Sebuah daftar disimpan
 * utuh-menggantikan, bukan per baris. Dengan placeholder, staf yang
 * menyunting satu poin lalu menyimpan akan kehilangan empat poin
 * lainnya — baris yang tampak terisi ternyata kosong, dan yang tersisa
 * di beranda hanya satu. Tidak ada galat, dan ketahuannya baru setelah
 * halaman depan dibuka.
 *
 * Dengan nilai sungguhan, menyunting satu baris hanya mengubah baris
 * itu. Menghapus seluruh barisnya tetap mengembalikan daftar ke
 * bawaan, karena daftar kosong tidak disimpan.
 */
function BarisBerulang({
    nama,
    isi,
    contoh,
    berpasangan,
}: {
    nama: string;
    isi: (string | Pasangan)[];
    contoh: (string | Pasangan)[];
    berpasangan: boolean;
}) {
    // Bawaan dipakai hanya ketika belum ada yang tersimpan sama sekali.
    const nilaiAwal = isi.length > 0 ? isi : contoh;
    const [baris, setBaris] = useState<number[]>(
        Array.from({ length: Math.max(nilaiAwal.length, 1) }, (_, i) => i),
    );

    return (
        <div className="grid gap-2">
            {baris.map((kunci, i) => {
                const nilaiBaris = nilaiAwal[i];

                return (
                    <div key={kunci} className="flex items-start gap-2">
                        <span className="w-6 shrink-0 pt-2.5 text-xs text-muted-foreground">
                            {i + 1}.
                        </span>

                        {berpasangan ? (
                            <div className="grid flex-1 gap-2 sm:grid-cols-[12rem_1fr]">
                                <Input
                                    name={`${nama}[${i}][nilai]`}
                                    defaultValue={
                                        (nilaiBaris as Pasangan | undefined)
                                            ?.nilai ?? ''
                                    }
                                    placeholder="Angka atau kata kunci"
                                />
                                <Input
                                    name={`${nama}[${i}][label]`}
                                    defaultValue={
                                        (nilaiBaris as Pasangan | undefined)
                                            ?.label ?? ''
                                    }
                                    placeholder="Keterangan"
                                />
                            </div>
                        ) : (
                            <Input
                                name={`${nama}[]`}
                                defaultValue={(nilaiBaris as string) ?? ''}
                                placeholder="Satu baris satu poin"
                            />
                        )}

                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() =>
                                setBaris((kini) =>
                                    kini.length === 1
                                        ? kini
                                        : kini.filter((k) => k !== kunci),
                                )
                            }
                            aria-label={`Hapus baris ${i + 1}`}
                        >
                            ×
                        </Button>
                    </div>
                );
            })}

            <div>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() =>
                        setBaris((kini) => [...kini, Math.max(...kini, -1) + 1])
                    }
                >
                    Tambah baris
                </Button>
            </div>
        </div>
    );
}

function Kolom({
    kolom,
    nilai,
    bawaan,
    bawaanEn,
    errors,
}: {
    kolom: Kolom;
    nilai: Record<string, unknown>;
    bawaan: Record<string, unknown>;
    bawaanEn: Record<string, unknown>;
    errors: Record<string, string>;
}) {
    const k = kolom.kunci;

    if (kolom.jenis === 'gambar') {
        const terpasang = teks(nilai[k]);

        return (
            <div className="grid gap-1.5">
                <Label htmlFor={k}>{kolom.label}</Label>
                {terpasang === '' ? (
                    <div className="grid size-28 place-items-center rounded-full bg-ds-canvas text-xs text-ds-ink-faint">
                        Belum ada
                    </div>
                ) : (
                    <img
                        src={mediaUrl(terpasang) ?? ''}
                        alt=""
                        aria-hidden
                        width={112}
                        height={112}
                        className="size-28 rounded-full object-cover"
                    />
                )}
                <Input
                    id={k}
                    name={k}
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    className="max-w-sm text-xs"
                />
                <ImageHint
                    lebar={800}
                    tinggi={800}
                    maksMb={3}
                    catatan={kolom.bantuan}
                />
                <InputError message={errors[k]} />
                {terpasang !== '' && (
                    <CheckboxField name={`hapus_${k}`} label="Hapus foto" />
                )}
            </div>
        );
    }

    if (kolom.jenis === 'daftar' || kolom.jenis === 'pasangan') {
        const berpasangan = kolom.jenis === 'pasangan';

        return (
            <div className="grid gap-2 sm:col-span-2">
                <Label>{kolom.label}</Label>
                {kolom.bantuan && (
                    <p className="text-xs text-muted-foreground">
                        {kolom.bantuan}
                    </p>
                )}
                <BarisBerulang
                    nama={k}
                    isi={berpasangan ? pasangan(nilai[k]) : daftar(nilai[k])}
                    contoh={
                        berpasangan ? pasangan(bawaan[k]) : daftar(bawaan[k])
                    }
                    berpasangan={berpasangan}
                />
                <InputError message={errors[k]} />

                <details className="mt-1">
                    <summary className="cursor-pointer text-xs text-ds-blue-600">
                        Versi Inggris
                    </summary>
                    <div className="mt-2">
                        <BarisBerulang
                            nama={`${k}_en`}
                            isi={
                                berpasangan
                                    ? pasangan(nilai[`${k}_en`])
                                    : daftar(nilai[`${k}_en`])
                            }
                            contoh={
                                berpasangan
                                    ? pasangan(bawaanEn[k])
                                    : daftar(bawaanEn[k])
                            }
                            berpasangan={berpasangan}
                        />
                    </div>
                </details>
            </div>
        );
    }

    const panjang = kolom.jenis === 'paragraf';

    return (
        <div className={`grid gap-1.5 ${panjang ? 'sm:col-span-2' : ''}`}>
            <Label htmlFor={k}>{kolom.label}</Label>

            {panjang ? (
                <textarea
                    id={k}
                    name={k}
                    rows={3}
                    defaultValue={teks(nilai[k])}
                    placeholder={teks(bawaan[k])}
                    className={TEXTAREA}
                />
            ) : (
                <Input
                    id={k}
                    name={k}
                    defaultValue={teks(nilai[k])}
                    placeholder={teks(bawaan[k])}
                />
            )}

            {kolom.bantuan && (
                <p className="text-xs text-muted-foreground">{kolom.bantuan}</p>
            )}
            <InputError message={errors[k]} />

            <details>
                <summary className="cursor-pointer text-xs text-ds-blue-600">
                    Versi Inggris
                </summary>
                <div className="mt-2">
                    {panjang ? (
                        <textarea
                            name={`${k}_en`}
                            rows={3}
                            defaultValue={teks(nilai[`${k}_en`])}
                            placeholder={teks(bawaanEn[k])}
                            className={TEXTAREA}
                        />
                    ) : (
                        <Input
                            name={`${k}_en`}
                            defaultValue={teks(nilai[`${k}_en`])}
                            placeholder={teks(bawaanEn[k])}
                        />
                    )}
                    <InputError message={errors[`${k}_en`]} />
                </div>
            </details>
        </div>
    );
}

export default function KontenForm({
    halaman,
    bagian,
    nilai,
    bawaan,
    bawaanEn,
}: Props) {
    return (
        <>
            <Head title={`Konten ${halaman.judul}`} />

            <div className={`${layout.page} ${layout.formPage}`}>
                <Flash />

                <div>
                    <h1 className={`${text.pageTitle}`}>
                        Konten {halaman.judul}
                    </h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Teks yang ditulis abu-abu adalah bawaan yang sedang
                        tampil. Kosongkan kolomnya untuk tetap memakainya.
                    </p>
                </div>

                <Form {...update.form(halaman.slug)} className="space-y-6">
                    {({ processing, errors }) => (
                        <>
                            {bagian.map((satu) => (
                                <section
                                    key={satu.judul}
                                    className={`space-y-4 ${surface.card} p-5`}
                                >
                                    <div>
                                        <h2 className={text.sectionTitle}>
                                            {satu.judul}
                                        </h2>
                                        {satu.catatan && (
                                            <p className={`mt-1 ${text.muted}`}>
                                                {satu.catatan}
                                            </p>
                                        )}
                                    </div>

                                    <div className={layout.formGrid}>
                                        {satu.kolom.map((kolom) => (
                                            <Kolom
                                                key={kolom.kunci}
                                                kolom={kolom}
                                                nilai={nilai}
                                                bawaan={bawaan}
                                                bawaanEn={bawaanEn}
                                                errors={errors}
                                            />
                                        ))}
                                    </div>
                                </section>
                            ))}

                            <div className="flex flex-wrap gap-3">
                                <Button type="submit" disabled={processing}>
                                    Simpan Konten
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

KontenForm.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Konten Halaman', href: '/admin/pengaturan/konten' },
        ]}
    >
        {page}
    </AppLayout>
);
