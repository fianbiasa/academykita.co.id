import { Head } from '@inertiajs/react';

export default function Dashboard() {
    return (
        <>
            <Head title="Dashboard Peserta" />
            <div className="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
                <div>
                    <h1 className="text-xl font-semibold">Dashboard Peserta</h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Pelatihan, berkas, dan sertifikat Anda akan tampil di sini.
                    </p>
                </div>
            </div>
        </>
    );
}
