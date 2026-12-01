import { Form, Head } from '@inertiajs/react';
import { Flash } from '@/components/admin/flash';
import AppLayout from '@/layouts/app-layout';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { update } from '@/routes/admin/settings';
import { destroy as kopDestroy, store as kopStore } from '@/routes/admin/kop';
import { text } from '@/lib/theme';
import { Input } from '@/components/ui/input';

interface SettingItem {
    key: string;
    label: string | null;
    type: string;
    value: string | null;
}

interface SettingsPageProps {
    groups: Record<string, SettingItem[]>;
    groupLabels: Record<string, string>;
    kop: Record<string, boolean>;
}

/**
 * Stempel dan tanda tangan yang dibubuhkan di sertifikat.
 *
 * Keduanya tidak pernah ikut repositori maupun folder publik: tanda
 * tangan direktur dan stempel perusahaan yang dapat diunduh bebas adalah
 * bahan pemalsuan dokumen. Yang tampil di sini hanya KEADAANNYA —
 * terpasang atau belum — karena gambarnya sendiri tidak boleh dilayani
 * ke peramban.
 */
function BerkasKop({ terpasang }: { terpasang: Record<string, boolean> }) {
    const berkas = [
        { jenis: 'tanda_tangan', label: 'Tanda tangan direktur' },
        { jenis: 'stempel', label: 'Stempel perusahaan' },
    ];

    return (
        <section className="space-y-4">
            <h2 className="text-sm font-semibold tracking-wide text-muted-foreground uppercase">
                Berkas Sertifikat
            </h2>

            <p className="text-xs text-muted-foreground">
                PNG dengan latar transparan, maksimal 2 MB. Berkas ini tidak
                dapat diunduh dari situs — hanya dipakai saat mencetak
                sertifikat.
            </p>

            <div className="grid gap-4 md:grid-cols-2">
                {berkas.map((item) => (
                    <div
                        key={item.jenis}
                        className="rounded-xl border border-ds-line p-4"
                    >
                        <div className="flex items-center justify-between gap-3">
                            <span className="text-sm font-semibold">
                                {item.label}
                            </span>
                            <span
                                className={`rounded-full px-2 py-0.5 text-[11px] font-semibold ${
                                    terpasang[item.jenis]
                                        ? 'bg-emerald-50 text-emerald-700'
                                        : 'bg-amber-50 text-amber-700'
                                }`}
                            >
                                {terpasang[item.jenis]
                                    ? 'Terpasang'
                                    : 'Belum ada'}
                            </span>
                        </div>

                        <Form {...kopStore.form()} className="mt-3 space-y-2">
                            {({ processing, errors }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="jenis"
                                        value={item.jenis}
                                    />
                                    <Input
                                        type="file"
                                        name="berkas"
                                        accept="image/png"
                                        required
                                    />
                                    <InputError message={errors.berkas} />
                                    <Button
                                        type="submit"
                                        size="sm"
                                        disabled={processing}
                                    >
                                        {terpasang[item.jenis]
                                            ? 'Ganti'
                                            : 'Unggah'}
                                    </Button>
                                </>
                            )}
                        </Form>

                        {terpasang[item.jenis] && (
                            <Form {...kopDestroy.form()} className="mt-2">
                                {({ processing }) => (
                                    <>
                                        <input
                                            type="hidden"
                                            name="jenis"
                                            value={item.jenis}
                                        />
                                        <button
                                            type="submit"
                                            disabled={processing}
                                            className="text-xs font-medium text-rose-600 hover:underline disabled:opacity-50"
                                        >
                                            Hapus berkas
                                        </button>
                                    </>
                                )}
                            </Form>
                        )}
                    </div>
                ))}
            </div>
        </section>
    );
}

export default function Settings({
    groups,
    groupLabels,
    kop,
}: SettingsPageProps) {
    return (
        <>
            <Head title="Pengaturan Sistem" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4">
                <Flash />

                <div>
                    <h1 className={`${text.pageTitle}`}>Pengaturan Sistem</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Data lembaga yang tampil di situs publik, invoice, dan
                        sertifikat.
                    </p>
                </div>

                <BerkasKop terpasang={kop} />

                <Form {...update.form()} className="space-y-8">
                    {({ processing, errors, recentlySuccessful }) => (
                        <>
                            {Object.entries(groups).map(([group, items]) => (
                                <section key={group} className="space-y-4">
                                    <h2 className="text-sm font-semibold tracking-wide text-muted-foreground uppercase">
                                        {groupLabels[group] ?? group}
                                    </h2>

                                    <div className="grid gap-4 md:grid-cols-2">
                                        {items.map((item) => (
                                            <div
                                                key={item.key}
                                                className="grid gap-2"
                                            >
                                                <Label htmlFor={item.key}>
                                                    {item.label ?? item.key}
                                                </Label>
                                                <Input
                                                    id={item.key}
                                                    name={`settings[${item.key}]`}
                                                    defaultValue={
                                                        item.value ?? ''
                                                    }
                                                />
                                                <p className="text-xs text-muted-foreground">
                                                    {item.key}
                                                </p>
                                                <InputError
                                                    message={
                                                        errors[
                                                            `settings.${item.key}`
                                                        ]
                                                    }
                                                />
                                            </div>
                                        ))}
                                    </div>
                                </section>
                            ))}

                            <div className="flex items-center gap-3">
                                <Button type="submit" disabled={processing}>
                                    Simpan perubahan
                                </Button>

                                {recentlySuccessful && (
                                    <p className={`${text.muted}`}>
                                        Tersimpan.
                                    </p>
                                )}
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

Settings.layout = (page: React.ReactNode) => (
    <AppLayout
        breadcrumbs={[
            { title: 'Dashboard', href: '/admin' },
            { title: 'Pengaturan Sistem', href: '/admin/pengaturan' },
        ]}
    >
        {page}
    </AppLayout>
);
