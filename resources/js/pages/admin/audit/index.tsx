import { Head, router } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import { Flash } from '@/components/admin/flash';
import { EmptyState } from '@/components/public/empty-state';
import { Pagination } from '@/components/public/pagination';
import AppLayout from '@/layouts/app-layout';
import { layout, surface, text } from '@/lib/theme';
import { index } from '@/routes/admin/audit';
import type { Paginated } from '@/types/public';
import { Input } from '@/components/ui/input';

interface Row {
    id: number;
    action: string;
    actionLabel: string;
    description: string | null;
    actorName: string;
    actorEmail: string | null;
    ipAddress: string | null;
    properties: Record<string, unknown> | null;
    createdAt: string | null;
}

interface Props {
    logs: Paginated<Row>;
    actions: { value: string; label: string }[];
    actors: { id: number; name: string }[];
    filters: {
        tindakan?: string;
        pelaku?: number;
        dari?: string;
        sampai?: string;
    };
}

/**
 * Rincian satu baris jejak, dibuka atas permintaan.
 *
 * Nilai sebelum/sesudah sengaja tidak ikut terbuka: daftar yang memuat
 * semuanya sekaligus justru tidak terbaca, dan yang dicari biasanya satu
 * baris saja.
 */
function Rincian({ properties }: { properties: Record<string, unknown> }) {
    return (
        <dl className="mt-3 grid gap-1.5 rounded-lg bg-muted/40 p-3 text-xs">
            {Object.entries(properties).map(([key, value]) => (
                <div key={key} className="flex flex-wrap justify-between gap-3">
                    <dt className="text-muted-foreground">{key}</dt>
                    <dd className="font-mono break-all">
                        {typeof value === 'object' && value !== null
                            ? JSON.stringify(value)
                            : String(value)}
                    </dd>
                </div>
            ))}
        </dl>
    );
}

export default function AuditIndex({ logs, actions, actors, filters }: Props) {
    const [dibuka, setDibuka] = useState<number | null>(null);

    const apply = (next: Record<string, string | undefined>) =>
        router.get(
            index().url,
            {
                tindakan: filters.tindakan,
                pelaku: filters.pelaku,
                dari: filters.dari,
                sampai: filters.sampai,
                ...next,
                page: undefined,
            },
            { preserveState: true, replace: true },
        );

    return (
        <>
            <Head title="Jejak Audit" />

            <div className={layout.page}>
                <Flash />

                <div>
                    <h1 className={text.pageTitle}>Jejak Audit</h1>
                    <p className={`mt-1 ${text.muted}`}>
                        Catatan tindakan yang menyangkut uang, kelulusan, dan
                        kewenangan akun. Baris di sini tidak pernah disunting
                        maupun dihapus.
                    </p>
                </div>

                <div className="flex flex-wrap gap-3">
                    <select
                        value={filters.tindakan ?? ''}
                        onChange={(e) =>
                            apply({ tindakan: e.target.value || undefined })
                        }
                        aria-label="Saring berdasarkan jenis tindakan"
                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option value="">Semua tindakan</option>
                        {actions.map((action) => (
                            <option key={action.value} value={action.value}>
                                {action.label}
                            </option>
                        ))}
                    </select>

                    <select
                        value={filters.pelaku ?? ''}
                        onChange={(e) =>
                            apply({ pelaku: e.target.value || undefined })
                        }
                        aria-label="Saring berdasarkan pelaku"
                        className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                    >
                        <option value="">Semua pelaku</option>
                        {actors.map((actor) => (
                            <option key={actor.id} value={actor.id}>
                                {actor.name}
                            </option>
                        ))}
                    </select>

                    <Input
                        type="date"
                        aria-label="Dari tanggal"
                        defaultValue={filters.dari}
                        onChange={(e) =>
                            apply({ dari: e.target.value || undefined })
                        }
                        className="w-40"
                    />
                    <Input
                        type="date"
                        aria-label="Sampai tanggal"
                        defaultValue={filters.sampai}
                        onChange={(e) =>
                            apply({ sampai: e.target.value || undefined })
                        }
                        className="w-40"
                    />
                </div>

                {logs.data.length === 0 ? (
                    <EmptyState
                        title="Belum ada jejak pada filter ini"
                        description="Tindakan sensitif akan tercatat di sini begitu dilakukan."
                    />
                ) : (
                    <ol className="space-y-3">
                        {logs.data.map((log) => (
                            <li key={log.id} className={`${surface.card} p-4`}>
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <p className="flex items-center gap-2 font-medium">
                                            <ShieldCheck
                                                className="size-4 shrink-0 text-muted-foreground"
                                                aria-hidden
                                            />
                                            {log.actionLabel}
                                        </p>
                                        {log.description && (
                                            <p className={`mt-1 ${text.muted}`}>
                                                {log.description}
                                            </p>
                                        )}
                                    </div>

                                    <div className="text-right text-xs text-muted-foreground">
                                        <p>{log.createdAt} WIB</p>
                                        <p>
                                            {log.actorName}
                                            {log.ipAddress &&
                                                ` · ${log.ipAddress}`}
                                        </p>
                                    </div>
                                </div>

                                {log.properties && (
                                    <>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setDibuka((sebelumnya) =>
                                                    sebelumnya === log.id
                                                        ? null
                                                        : log.id,
                                                )
                                            }
                                            className="mt-2 text-xs text-muted-foreground underline"
                                        >
                                            {dibuka === log.id
                                                ? 'Sembunyikan rincian'
                                                : 'Lihat rincian'}
                                        </button>

                                        {dibuka === log.id && (
                                            <Rincian
                                                properties={log.properties}
                                            />
                                        )}
                                    </>
                                )}
                            </li>
                        ))}
                    </ol>
                )}

                <Pagination meta={logs} />
            </div>
        </>
    );
}

AuditIndex.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
