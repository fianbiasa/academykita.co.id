import { Link } from '@inertiajs/react';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { NavGroup } from '@/types';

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
                    className="px-2 py-0"
                >
                    {group.label && (
                        <SidebarGroupLabel>{group.label}</SidebarGroupLabel>
                    )}
                    <SidebarMenu>
                        {group.items.map((item) => (
                            <SidebarMenuItem key={item.title}>
                                <SidebarMenuButton
                                    asChild
                                    isActive={isCurrentUrl(item.href)}
                                    tooltip={{ children: item.title }}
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
