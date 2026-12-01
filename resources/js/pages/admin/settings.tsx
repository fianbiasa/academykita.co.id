import { Form, Head } from '@inertiajs/react';
import { Flash } from '@/components/admin/flash';
import AppLayout from '@/layouts/app-layout';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { update } from '@/routes/admin/settings';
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
}

export default function Settings({ groups, groupLabels }: SettingsPageProps) {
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
