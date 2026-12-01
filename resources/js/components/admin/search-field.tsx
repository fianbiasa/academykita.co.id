import { Search } from 'lucide-react';

/**
 * Kotak pencarian di kepala halaman daftar.
 *
 * Sembilan halaman daftar punya kotak pencarian, dan sebelum komponen
 * ini ada, kesembilannya menulis gayanya sendiri — tanpa ikon, dengan
 * tinggi dan sudut yang berbeda-beda dari kotak pencarian di topbar
 * tepat di atasnya.
 */
export function SearchField({
    name = 'q',
    defaultValue = '',
    placeholder = 'Cari…',
    ...props
}: React.ComponentProps<'input'>) {
    return (
        <div className="relative max-w-sm flex-1">
            <Search
                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ds-ink-faint"
                aria-hidden
            />
            <input
                {...props}
                type="search"
                name={name}
                defaultValue={defaultValue}
                placeholder={placeholder}
                className="shadow-ds h-10 w-full rounded-xl border border-ds-line bg-white pr-3 pl-9 text-[13px] text-ds-ink placeholder:text-ds-ink-faint focus:border-ds-blue-200 focus:outline-none"
            />
        </div>
    );
}
