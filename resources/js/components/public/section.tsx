import { type PropsWithChildren, type ReactNode } from 'react';

interface SectionProps extends PropsWithChildren {
    title: string;
    subtitle?: string;
    description?: string;
    action?: ReactNode;
    tone?: 'light' | 'dark';
}

export function Section({
    title,
    subtitle,
    description,
    action,
    tone = 'light',
    children,
}: SectionProps) {
    const dark = tone === 'dark';

    return (
        <section className={dark ? 'bg-kita-navy-950 py-16' : 'bg-white py-16'}>
            <div className="mx-auto max-w-6xl px-4">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2
                            className={
                                dark
                                    ? 'text-2xl font-bold text-white'
                                    : 'text-2xl font-bold text-kita-navy-900'
                            }
                        >
                            {title}
                        </h2>
                        {subtitle && (
                            <p className="mt-1 text-sm font-medium text-kita-green-600 italic">
                                {subtitle}
                            </p>
                        )}
                        {description && (
                            <p
                                className={
                                    dark
                                        ? 'mt-3 max-w-2xl text-sm text-kita-navy-100'
                                        : 'mt-3 max-w-2xl text-sm text-kita-navy-500'
                                }
                            >
                                {description}
                            </p>
                        )}
                    </div>
                    {action}
                </div>

                <div className="mt-8">{children}</div>
            </div>
        </section>
    );
}
