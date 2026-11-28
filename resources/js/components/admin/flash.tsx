import { usePage } from '@inertiajs/react';

export function Flash() {
    const { flash } = usePage<{ flash: { success?: string; error?: string } }>()
        .props;

    if (!flash?.success && !flash?.error) {
        return null;
    }

    return (
        <p
            role="status"
            className={
                flash.success
                    ? 'rounded-md bg-emerald-100 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'
                    : 'rounded-md bg-rose-100 px-4 py-3 text-sm text-rose-800 dark:bg-rose-950 dark:text-rose-300'
            }
        >
            {flash.success ?? flash.error}
        </p>
    );
}
