import { usePage } from '@inertiajs/react';
import type { CompanyInfo } from '@/types/public';

export default function AppLogo() {
    const { company } = usePage<{ company?: CompanyInfo }>().props;

    return (
        <>
            <img
                src="/images/kita-mark.png"
                alt=""
                width={64}
                height={64}
                className="size-8 shrink-0"
            />
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="mb-0.5 truncate leading-tight font-semibold">
                    {company?.shortName ?? 'KITA'}
                </span>
                <span className="truncate text-xs leading-tight text-muted-foreground">
                    Training Academy
                </span>
            </div>
        </>
    );
}
