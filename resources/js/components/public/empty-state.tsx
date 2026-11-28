import { type ReactNode } from 'react';

export function EmptyState({
    title,
    description,
    action,
}: {
    title: string;
    description: string;
    action?: ReactNode;
}) {
    return (
        <div className="rounded-xl border border-dashed border-kita-navy-100 bg-kita-navy-50/50 px-6 py-12 text-center">
            <p className="text-sm font-semibold text-kita-navy-900">{title}</p>
            <p className="mx-auto mt-2 max-w-md text-sm text-kita-navy-500">
                {description}
            </p>
            {action && <div className="mt-5">{action}</div>}
        </div>
    );
}
