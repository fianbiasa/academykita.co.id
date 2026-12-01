import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { Flash } from '@/components/admin/flash';
import InputError from '@/components/input-error';
import { CheckboxField } from '@/components/admin/resource-field';
import { ImageHint } from '@/components/admin/image-hint';
import { mediaUrl } from '@/lib/media';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { index, update } from '@/routes/admin/mentors';
import { layout, surface, text } from '@/lib/theme';

interface Sertifikasi {
    name?: string | null;
    issuer?: string | null;
    number?: string | null;
    year?: number | null;
}

interface Profile {
    academic_title: string | null;
    headline: string | null;
    bio: string | null;
    expertise: string[];
    certifications: Sertifikasi[];
    is_assessor: boolean;
    assessor_license_number: string | null;
    linkedin_url: string | null;
    is_published: boolean;
}

interface Props {
    mentor: {
        id: number;
        name: string;
        email: string;
        avatarPath: string | null;
    };
    profile: Profile | null;
}

/** Baris keahlian: satu kolom teks yang dapat ditambah dan dihapus. */
function Keahlian({ nilai, error }: { nilai: string[]; error?: string }) {
    const [baris, setBaris] = useState<number[]>(
        Array.from({ length: Math.max(nilai.length, 1) }, (_, i) => i),
    );

    return (
        <div className="grid gap-2">
            <Label>Bidang keahlian</Label>
            <p className="text-xs text-muted-foreground">
                Tampil sebagai lencana di kartu pengajar. Satu baris satu
                bidang.
            </p>

            <div className="mt-1 grid gap-2">
                {baris.map((kunci, i) => (
                    <div key={kunci} className="flex items-start gap-2">
                        <span className="w-6 shrink-0 pt-2.5 text-xs text-muted-foreground">
                            {i + 1}.
                        </span>
                        <Input
                            name="expertise[]"
                            defaultValue={nilai[i] ?? ''}
                            placeholder="K3 Migas"
                        />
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
                            aria-label={`Hapus keahlian ${i + 1}`}
                        >
                            ×
                        </Button>
                    </div>
                ))}
            </div>

            <div>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() =>
                        setBaris((kini) => [...kini, Math.max(...kini, -1) + 1])
                    }
                >
                    Tambah keahlian
                </Button>
            </div>

            <InputError message={error} />
        </div>
    );
}

/**
 * Baris sertifikasi: empat kolom yang harus tetap sebaris.
 *
 * Nama sertifikatnya yang menentukan barisnya ikut tersimpan — penerbit
 * dan nomor tanpa namanya tidak berarti apa pun di halaman publik.
 */
function SertifikasiBaris({ nilai }: { nilai: Sertifikasi[] }) {
    const [baris, setBaris] = useState<number[]>(
        Array.from({ length: Math.max(nilai.length, 1) }, (_, i) => i),
    );

    return (
        <div className="grid gap-2">
            <Label>Sertifikasi yang dimiliki</Label>
            <p className="text-xs text-muted-foreground">
                Baris tanpa nama sertifikat tidak disimpan.
            </p>

            <div className="mt-1 grid gap-3">
                {baris.map((kunci, i) => (
                    <div
                        key={kunci}
                        className={`${surface.inset} grid gap-2 p-3 sm:grid-cols-[1fr_1fr_auto]`}
                    >
                        <Input
                            name={`certifications[${i}][name]`}
                            defaultValue={nilai[i]?.name ?? ''}
                            placeholder="Nama sertifikat"
                            className="sm:col-span-2"
                        />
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
                            aria-label={`Hapus sertifikasi ${i + 1}`}
                        >
                            ×
                        </Button>
                        <Input
                            name={`certifications[${i}][issuer]`}
                            defaultValue={nilai[i]?.issuer ?? ''}
                            placeholder="Penerbit, mis. BNSP"
                        />
                        <Input
                            name={`certifications[${i}][number]`}
                            defaultValue={nilai[i]?.number ?? ''}
                            placeholder="Nomor"
                        />
                        <Input
                            name={`certifications[${i}][year]`}
                            type="number"
                            inputMode="numeric"
                            min={1950}
                            max={new Date().getFullYear() + 1}
                            defaultValue={nilai[i]?.year ?? ''}
                            placeholder="Tahun"
                            className="sm:w-28"
                        />
                    </div>
                ))}
            </div>

            <div>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() =>
                        setBaris((kini) => [...kini, Math.max(...kini, -1) + 1])
                    }
                >
                    Tambah sertifikasi
                </Button>
            </div>
        </div>
    );
}

export default function MentorForm({ mentor, profile }: Props) {
    const [asesor, setAsesor] = useState(profile?.is_assessor ?? false);

    return (
        <>
            <Head title={`Profil ${mentor.name}`} />

            <div className={`${layout.page} ${layout.formPage}`}>
                <Flash />

                <div>
                    <h1 className={`${text.pageTitle}`}>{mentor.name}</h1>
                    <p className={`mt-1 ${text.muted}`}>{mentor.email}</p>
                </div>

                <Form {...update.form(mentor.id)} className="space-y-6">
                    {({ processing, errors }) => (
                        <>
                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className={text.sectionTitle}>
                                    Tampil di Halaman Publik
                                </h2>

                                <div className="grid gap-5 sm:grid-cols-[13rem_1fr] sm:items-start">
                                    {/*
                                        Foto dipratinjau bulat, sama
                                        seperti di halaman /pengajar.
                                        Pratinjau persegi membuat wajah
                                        yang terpotong di sisi atas baru
                                        ketahuan setelah terbit.
                                    */}
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="foto">
                                            Foto pengajar
                                        </Label>
                                        {mentor.avatarPath === null ? (
                                            <div className="grid size-28 place-items-center rounded-full bg-ds-canvas text-xs text-ds-ink-faint">
                                                Belum ada
                                            </div>
                                        ) : (
                                            <img
                                                src={
                                                    mediaUrl(
                                                        mentor.avatarPath,
                                                    ) ?? ''
                                                }
                                                alt={`Foto ${mentor.name}`}
                                                width={112}
                                                height={112}
                                                loading="lazy"
                                                className="size-28 rounded-full object-cover"
                                            />
                                        )}
                                        <Input
                                            id="foto"
                                            name="foto"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            className="text-xs"
                                        />
                                        <ImageHint
                                            lebar={600}
                                            tinggi={600}
                                            maksMb={2}
                                            catatan="Persegi, wajah di tengah."
                                        />
                                        <InputError message={errors.foto} />
                                        {mentor.avatarPath !== null && (
                                            <CheckboxField
                                                name="hapus_foto"
                                                label="Hapus foto"
                                            />
                                        )}
                                    </div>

                                    <div className={layout.formGrid}>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="academic_title">
                                                Gelar
                                            </Label>
                                            <Input
                                                id="academic_title"
                                                name="academic_title"
                                                defaultValue={
                                                    profile?.academic_title ??
                                                    ''
                                                }
                                                placeholder="S.T, M.K3"
                                            />
                                            <InputError
                                                message={errors.academic_title}
                                            />
                                        </div>

                                        <div className="grid gap-1.5">
                                            <Label htmlFor="linkedin_url">
                                                Tautan LinkedIn
                                            </Label>
                                            <Input
                                                id="linkedin_url"
                                                name="linkedin_url"
                                                type="url"
                                                defaultValue={
                                                    profile?.linkedin_url ?? ''
                                                }
                                                placeholder="https://linkedin.com/in/…"
                                            />
                                            <InputError
                                                message={errors.linkedin_url}
                                            />
                                        </div>

                                        <div className="grid gap-1.5 sm:col-span-2">
                                            <Label htmlFor="headline">
                                                Headline
                                            </Label>
                                            <Input
                                                id="headline"
                                                name="headline"
                                                defaultValue={
                                                    profile?.headline ?? ''
                                                }
                                                placeholder="Praktisi K3 Migas 12 tahun"
                                            />
                                            <p className="text-xs text-muted-foreground">
                                                Satu baris yang menjelaskan
                                                siapa orang ini. Wajib bila
                                                profilnya diterbitkan.
                                            </p>
                                            <InputError
                                                message={errors.headline}
                                            />
                                        </div>

                                        <div className="grid gap-1.5 sm:col-span-2">
                                            <Label htmlFor="bio">
                                                Biografi
                                            </Label>
                                            <textarea
                                                id="bio"
                                                name="bio"
                                                rows={5}
                                                defaultValue={
                                                    profile?.bio ?? ''
                                                }
                                                className="min-h-[120px] rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            />
                                            <InputError message={errors.bio} />
                                        </div>

                                        <div className="sm:col-span-2">
                                            <Keahlian
                                                nilai={profile?.expertise ?? []}
                                                error={errors.expertise}
                                            />
                                        </div>

                                        <div className="sm:col-span-2">
                                            <SertifikasiBaris
                                                nilai={
                                                    profile?.certifications ??
                                                    []
                                                }
                                            />
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <section
                                className={`space-y-4 ${surface.card} p-5`}
                            >
                                <h2 className={text.sectionTitle}>
                                    Lisensi Asesor
                                </h2>

                                <p className={text.muted}>
                                    Hanya asesor berlisensi yang dapat
                                    menetapkan hasil asesmen{' '}
                                    <strong className="font-semibold text-ds-ink">
                                        Kompeten
                                    </strong>
                                    , dan dari hasil itulah sertifikat
                                    kompetensi terbit. Menyalakan tanda ini
                                    tercatat di jejak audit.
                                </p>

                                {/*
                                    Tidak memakai CheckboxField karena
                                    kolom nomor lisensinya muncul dan
                                    hilang mengikuti tanda ini — dan itu
                                    menuntut keadaannya dibaca React.
                                */}
                                <div>
                                    <label className="flex items-center gap-2 text-sm">
                                        <input
                                            type="hidden"
                                            name="is_assessor"
                                            value="0"
                                        />
                                        <input
                                            type="checkbox"
                                            name="is_assessor"
                                            value="1"
                                            defaultChecked={asesor}
                                            onChange={(e) =>
                                                setAsesor(e.target.checked)
                                            }
                                            className="size-4 accent-ds-blue-600"
                                        />
                                        Asesor kompetensi berlisensi
                                    </label>
                                </div>

                                {asesor && (
                                    <div className="grid max-w-sm gap-1.5">
                                        <Label htmlFor="assessor_license_number">
                                            Nomor lisensi asesor
                                        </Label>
                                        <Input
                                            id="assessor_license_number"
                                            name="assessor_license_number"
                                            defaultValue={
                                                profile?.assessor_license_number ??
                                                ''
                                            }
                                            placeholder="MET.000.000000 0000"
                                        />
                                        <InputError
                                            message={
                                                errors.assessor_license_number
                                            }
                                        />
                                    </div>
                                )}
                            </section>

                            <section
                                className={`space-y-3 ${surface.card} p-5`}
                            >
                                <h2 className={text.sectionTitle}>
                                    Penerbitan
                                </h2>
                                <CheckboxField
                                    name="is_published"
                                    label="Tampilkan di halaman /pengajar"
                                    defaultChecked={profile?.is_published}
                                />
                                <p className={text.muted}>
                                    Profil yang tidak diterbitkan tetap dapat
                                    mengajar dan merekam presensi; ia hanya
                                    tidak muncul di situs publik.
                                </p>
                                <InputError message={errors.is_published} />
                            </section>

                            <div className="flex flex-wrap gap-3">
                                <Button type="submit" disabled={processing}>
                                    Simpan Profil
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

MentorForm.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Pengajar', href: '/admin/pengajar' },
        ]}
    >
        {page}
    </AppLayout>
);
