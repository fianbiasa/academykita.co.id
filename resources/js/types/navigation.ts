import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
};

/**
 * Sekelompok menu yang satu fungsi.
 *
 * Label boleh dikosongkan untuk kelompok pembuka — Dashboard berdiri
 * sendiri di atas tanpa perlu judul.
 */
export type NavGroup = {
    label?: string;
    items: NavItem[];
};
