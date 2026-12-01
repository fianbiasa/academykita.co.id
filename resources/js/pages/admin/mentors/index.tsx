import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { DataTable, StatusBadge } from '@/components/admin/data-table';
import { Flash } from '@/components/admin/flash';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import { edit, index } from '@/routes/admin/mentors';
import { index as usersIndex } from '@/routes/admin/users';
import { layout, text } from '@/lib/theme';
import { mediaUrl } from '@/lib/media';

interface Mentor {
    id: number;
    name: string;
    email: string;
    avatarPath: string | null;
    isActive: boolean;
    hasProfile: boolean;
    headline: string | null;
    isAssessor: boolean;
    isPublished: boolean;
}

export default function MentorIndex({
    mentors,
    filters,
}: {
    mentors: Mentor[];
    filters: { cari: string };
}) {
    const belumLengkap = mentors.filter((m) => !m.hasProfile).length;
    const [cari, setCari] = useState(filters.cari ?? '');

    const submitCari = (event: React.FormEvent) => {
        event.preventDefault();
        router.get(
            index().url,
            { cari: cari || undefined },
            { preserveState: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Pengajar" />

            <div className={`${layout.page}`}>
                <Flash />

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className={`${text.pageTitle}`}>Pengajar</h1>
                        <p className={`mt-1 ${text.muted}`}>
                            {mentors.length} akun berperan Mentor
                            {belumLengkap > 0 &&
                                ` · ${belumLengkap} belum punya profil`}
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={usersIndex()}>Tambah Akun Mentor</Link>
                    </Button>
                </div>

                {/*
                    Dua hal yang tidak terbaca dari tabel di bawah, dan
                    keduanya diam saja ketika salah: profil yang tidak
                    diterbitkan membuat pengajarnya hilang dari halaman
                    publik, dan tanpa tanda asesor tidak seorang pun dapat
                    menetapkan hasil Kompeten.
                */}
                <div className="rounded-xl border border-ds-blue-200 bg-ds-blue-50 px-4 py-3 text-[13px] text-ds-ink-soft">
                    <p>
                        <strong className="font-semibold text-ds-ink">
                            Terbit
                        </strong>{' '}
                        menentukan apakah pengajar tampil di halaman{' '}
                        <code className="font-mono text-xs">/pengajar</code>.{' '}
                        <strong className="font-semibold text-ds-ink">
                            Asesor
                        </strong>{' '}
                        memberi hak menetapkan hasil asesmen Kompeten — dasar
                        terbitnya sertifikat kompetensi.
                    </p>
                </div>

                <form onSubmit={submitCari} className="flex max-w-md gap-2">
                    <Input
                        value={cari}
                        onChange={(event) => setCari(event.target.value)}
                        placeholder="Cari nama atau email"
                    />
                    <Button type="submit" variant="outline">
                        Cari
                    </Button>
                </form>

                <DataTable
                    rows={mentors}
                    rowKey={(m) => m.id}
                    empty="Belum ada akun berperan Mentor. Buat lewat Manajemen Akun."
                    columns={[
                        {
                            header: 'Nama',
                            cell: (m) => (
                                <div className="flex items-center gap-3">
                                    {m.avatarPath === null ? (
                                        <span className="grid size-9 shrink-0 place-items-center rounded-full bg-ds-canvas text-[10px] text-ds-ink-faint">
                                            —
                                        </span>
                                    ) : (
                                        <img
                                            src={mediaUrl(m.avatarPath) ?? ''}
                                            alt=""
                                            aria-hidden
                                            width={36}
                                            height={36}
                                            loading="lazy"
                                            className="size-9 shrink-0 rounded-full object-cover"
                                        />
                                    )}
                                    <div className="min-w-0">
                                        <p className="font-medium">{m.name}</p>
                                        <p className="text-xs text-ds-ink-faint">
                                            {m.email}
                                        </p>
                                    </div>
                                </div>
                            ),
                        },
                        {
                            header: 'Headline',
                            cell: (m) =>
                                m.headline ?? (
                                    <span className="text-ds-ink-faint">—</span>
                                ),
                        },
                        {
                            header: 'Profil',
                            cell: (m) =>
                                m.hasProfile ? (
                                    <StatusBadge
                                        label="Terisi"
                                        tone="success"
                                    />
                                ) : (
                                    <StatusBadge
                                        label="Belum ada"
                                        tone="warning"
                                    />
                                ),
                        },
                        {
                            header: 'Terbit',
                            cell: (m) => (
                                <StatusBadge
                                    label={m.isPublished ? 'Ya' : 'Tidak'}
                                    tone={m.isPublished ? 'success' : 'neutral'}
                                />
                            ),
                        },
                        {
                            header: 'Asesor',
                            cell: (m) => (
                                <StatusBadge
                                    label={m.isAssessor ? 'Berlisensi' : '—'}
                                    tone={m.isAssessor ? 'info' : 'neutral'}
                                />
                            ),
                        },
                        {
                            header: 'Akun',
                            cell: (m) => (
                                <StatusBadge
                                    label={m.isActive ? 'Aktif' : 'Nonaktif'}
                                    tone={m.isActive ? 'success' : 'danger'}
                                />
                            ),
                        },
                        {
                            header: 'Aksi',
                            className: 'text-right',
                            cell: (m) => (
                                <Link
                                    href={edit(m.id)}
                                    className="rounded-lg px-2.5 py-1.5 text-[13px] font-medium text-ds-blue-600 transition-colors hover:bg-ds-blue-50"
                                >
                                    Ubah Profil
                                </Link>
                            ),
                        },
                    ]}
                />
            </div>
        </>
    );
}

MentorIndex.layout = (page: React.ReactNode) => (
    <AppLayout breadcrumbs={[{ title: 'Dashboard', href: '/admin' }]}>
        {page}
    </AppLayout>
);
