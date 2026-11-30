import { Link } from '@inertiajs/react';
import {
    finance,
    operations,
    receivables,
    summary,
} from '@/routes/admin/reports';
import { useCurrentUrl } from '@/hooks/use-current-url';

/**
 * Tab antar laporan.
 *
 * Keempatnya dibaca berurutan ketika seseorang menyiapkan rapat bulanan,
 * jadi perpindahannya dibuat satu klik alih-alih kembali ke sidebar.
 */
export function ReportNav() {
    const { isCurrentUrl } = useCurrentUrl();

    const tabs = [
        { label: 'Ringkasan', href: summary() },
        { label: 'Keuangan', href: finance() },
        { label: 'Piutang', href: receivables() },
        { label: 'Operasional', href: operations() },
    ];

    return (
        <nav className="flex flex-wrap gap-1 border-b">
            {tabs.map((tab) => (
                <Link
                    key={tab.label}
                    href={tab.href}
                    className={
                        isCurrentUrl(tab.href)
                            ? '-mb-px border-b-2 border-primary px-4 py-2 text-sm font-medium'
                            : '-mb-px border-b-2 border-transparent px-4 py-2 text-sm text-muted-foreground hover:text-foreground'
                    }
                >
                    {tab.label}
                </Link>
            ))}
        </nav>
    );
}
