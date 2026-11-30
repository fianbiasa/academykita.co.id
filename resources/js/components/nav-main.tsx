import { Link } from '@inertiajs/react';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import type { NavGroup } from '@/types';

/*
 * Item aktif ditandai pil biru pekat, bukan latar abu-abu.
 *
 * Ditulis sebagai varian `data-[active=true]:` agar menang atas gaya
 * bawaan komponen sidebar — gaya bawaannya memakai varian yang sama,
 * dan utilitas biasa akan selalu kalah kekhususan terhadapnya.
 */
const ITEM =
    'h-10 rounded-xl px-3 text-[13px] font-medium text-ds-ink-soft ' +
    'hover:bg-ds-blue-50 hover:text-ds-blue-600 ' +
    'data-[active=true]:bg-ds-blue-500 data-[active=true]:text-white ' +
    'data-[active=true]:font-semibold data-[active=true]:shadow-ds ' +
    'data-[active=true]:hover:bg-ds-blue-600 data-[active=true]:hover:text-white ' +
    '[&>svg]:size-[18px]';

/**
 * Navigasi utama area kerja, dikelompokkan menurut fungsinya.
 *
 * Dua puluh menu dalam satu daftar datar menuntut staf membaca seluruh
 * daftar untuk menemukan satu hal. Dikelompokkan, yang dicari cukup
 * ditebak dari kelompoknya — dan menu yang jarang dipakai tidak lagi
 * berdesakan dengan yang dipakai tiap hari.
 *
 * Label kelompok disembunyikan sendiri oleh SidebarGroupLabel ketika
 * sidebar diciutkan menjadi ikon, sehingga mode sempitnya tidak berubah.
 */
export function NavMain({ groups }: { groups: NavGroup[] }) {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <>
            {groups.map((group, index) => (
                <SidebarGroup
                    key={group.label ?? `kelompok-${index}`}
                    className="px-3 py-0"
                >
                    {group.label && (
                        <SidebarGroupLabel className="px-3 text-[11px] font-semibold tracking-wider text-ds-ink-faint uppercase">
                            {group.label}
                        </SidebarGroupLabel>
                    )}
                    <SidebarMenu>
                        {group.items.map((item) => (
                            <SidebarMenuItem key={item.title}>
                                <SidebarMenuButton
                                    asChild
                                    isActive={isCurrentUrl(item.href)}
                                    tooltip={{ children: item.title }}
                                    className={cn(ITEM)}
                                >
                                    <Link href={item.href} prefetch>
                                        {item.icon && <item.icon />}
                                        <span>{item.title}</span>
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        ))}
                    </SidebarMenu>
                </SidebarGroup>
            ))}
        </>
    );
}
