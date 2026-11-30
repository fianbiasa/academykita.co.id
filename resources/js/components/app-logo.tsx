import { usePage } from '@inertiajs/react';
import type { CompanyInfo } from '@/types/public';

/**
 * Blok merek di kepala sidebar.
 *
 * Logonya diletakkan di atas keping putih, bukan langsung di atas
 * sidebar. Tanda KITA berwarna navy pekat dan hijau; tanpa keping putih
 * ia menempel pada garis tepi sidebar dan terbaca sebagai noda.
 */
export default function AppLogo() {
    const { company } = usePage<{ company?: CompanyInfo }>().props;

    return (
        <>
            <span className="shadow-ds grid size-9 shrink-0 place-items-center rounded-xl bg-white ring-1 ring-ds-line">
                <img
                    src="/images/kita-mark.png"
                    alt=""
                    width={64}
                    height={64}
                    className="size-6"
                />
            </span>
            <div className="ml-0.5 grid flex-1 text-left">
                <span className="truncate text-[15px] leading-tight font-bold text-ds-ink">
                    {company?.shortName ?? 'KITA'}
                </span>
                <span className="truncate text-[11px] leading-tight text-ds-ink-faint">
                    Training Academy
                </span>
            </div>
        </>
    );
}
