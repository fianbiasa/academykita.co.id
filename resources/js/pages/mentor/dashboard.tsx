import { Head } from '@inertiajs/react';

export default function Dashboard() {
    return (
        <>
            <Head title="Dashboard Mentor" />
            <div className="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
                <div>
                    <h1 className="text-xl font-semibold">Dashboard Mentor</h1>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Batch dan sesi yang Anda ampu akan tampil di sini.
                    </p>
                </div>
            </div>
        </>
    );
}
