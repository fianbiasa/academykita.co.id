import { Link } from '@inertiajs/react';

export interface SearchHit {
    title: string;
    subtitle: string | null;
    excerpt: string | null;
    url: string;
}

/**
 * Satu kelompok hasil pencarian.
 *
 * Kelompok kosong tidak dirender sama sekali: daftar judul yang
 * semuanya berbunyi "tidak ada" membuat yang benar-benar ditemukan
 * tenggelam di antaranya.
 */
export function SearchGroup({
    label,
    hits,
}: {
    label: string;
    hits: SearchHit[];
}) {
    if (hits.length === 0) {
        return null;
    }

    return (
        <section>
            <h2 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                {label}
            </h2>

            <ul className="mt-3 divide-y rounded-xl border">
                {hits.map((hit) => (
                    <li key={hit.url}>
                        <Link
                            href={hit.url}
                            className="block px-5 py-3.5 transition-colors hover:bg-muted/50"
                        >
                            <p className="font-medium">{hit.title}</p>
                            {hit.subtitle && (
                                <p className="text-xs text-muted-foreground">
                                    {hit.subtitle}
                                </p>
                            )}
                            {hit.excerpt && (
                                <p className="mt-1 line-clamp-2 text-sm text-muted-foreground">
                                    {hit.excerpt}
                                </p>
                            )}
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}
