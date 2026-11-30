import { Form, usePage } from '@inertiajs/react';
import { Bell, Search } from 'lucide-react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { UserInfo } from '@/components/user-info';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { search as adminSearch } from '@/routes/admin';
import type { Auth, BreadcrumbItem as BreadcrumbItemType } from '@/types';

/**
 * Kepala area kerja.
 *
 * Putih, bergaris tipis di bawah, dan menempel saat halaman digulung —
 * pencarian serta identitas pengguna harus tetap terjangkau di daftar
 * yang panjang.
 *
 * Kotak pencariannya hanya untuk Staf dan Owner: hanya merekalah yang
 * punya halaman pencarian lintas menu. Menampilkannya kepada peserta
 * berarti menjanjikan pintu yang akan membalas 403.
 */
export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const role = auth?.user?.role;
    const bolehMencari = role === 'owner' || role === 'staff';

    return (
        <header className="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-3 border-b border-ds-line bg-white px-4 sm:px-6">
            <SidebarTrigger className="-ml-1 text-ds-ink-soft" />

            <div className="hidden min-w-0 md:block">
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>

            {bolehMencari && (
                <Form
                    {...adminSearch.form()}
                    className="ml-auto max-w-md flex-1"
                >
                    {() => (
                        <div className="relative">
                            <Search
                                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ds-ink-faint"
                                aria-hidden
                            />
                            <input
                                type="search"
                                name="q"
                                placeholder="Cari peserta, pendaftaran, tagihan…"
                                aria-label="Cari di area kerja"
                                className="h-10 w-full rounded-xl border border-ds-line bg-ds-canvas pr-3 pl-9 text-[13px] text-ds-ink placeholder:text-ds-ink-faint focus:border-ds-blue-200 focus:bg-white focus:outline-none"
                            />
                        </div>
                    )}
                </Form>
            )}

            <div
                className={`flex items-center gap-2 ${bolehMencari ? '' : 'ml-auto'}`}
            >
                <span
                    className="hidden size-9 place-items-center rounded-xl text-ds-ink-faint sm:grid"
                    aria-hidden
                >
                    <Bell className="size-[18px]" />
                </span>

                {auth?.user && (
                    <div className="hidden items-center gap-2 border-l border-ds-line pl-3 lg:flex">
                        <UserInfo user={auth.user} />
                    </div>
                )}
            </div>
        </header>
    );
}
