import { Link } from '@inertiajs/react';
import { useTranslation } from '@/lib/i18n';
import type { Paginated } from '@/types/public';

export function Pagination<T>({ meta }: { meta: Paginated<T> }) {
    const { t } = useTranslation();

    if (meta.last_page <= 1) {
        return null;
    }

    return (
        <nav
            className="mt-10 flex flex-wrap items-center justify-center gap-1"
            aria-label={t('common.pagination')}
        >
            {meta.links.map((link, index) =>
                link.url ? (
                    <Link
                        key={index}
                        href={link.url}
                        preserveScroll
                        aria-current={link.active ? 'page' : undefined}
                        className={
                            link.active
                                ? 'rounded-md bg-kita-navy-900 px-3 py-2 text-sm font-medium text-white'
                                : 'rounded-md px-3 py-2 text-sm text-kita-navy-500 hover:bg-kita-navy-50'
                        }
                        dangerouslySetInnerHTML={{ __html: link.label }}
                    />
                ) : (
                    <span
                        key={index}
                        className="rounded-md px-3 py-2 text-sm text-kita-navy-300"
                        dangerouslySetInnerHTML={{ __html: link.label }}
                    />
                ),
            )}
        </nav>
    );
}
