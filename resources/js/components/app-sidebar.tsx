import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    Award,
    SearchIcon,
    Share2,
    ChartNoAxesCombined,
    ScrollText,
    Stamp,
    CalendarCheck,
    BadgeCheck,
    Building2,
    CalendarDays,
    ClipboardList,
    CreditCard,
    Factory,
    FileCheck2,
    FileText,
    Globe,
    GraduationCap,
    Handshake,
    Images,
    ListTree,
    HelpCircle,
    Inbox,
    Layers,
    ListChecks,
    LayoutGrid,
    MonitorPlay,
    Newspaper,
    PenLine,
    Plug,
    Quote,
    Receipt,
    Settings2,
    Tags,
    UserCog,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { index as docsIndex } from '@/routes/docs';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { index as batchesIndex } from '@/routes/admin/batches';
import { index as auditIndex } from '@/routes/admin/audit';
import { summary as reportsSummary } from '@/routes/admin/reports';
import {
    dashboard as adminDashboard,
    search as adminSearch,
} from '@/routes/admin';
import { index as adminCertificatesIndex } from '@/routes/admin/certificates';
import { index as adminEventsIndex } from '@/routes/admin/events';
import { index as companiesIndex } from '@/routes/admin/companies';
import { index as adminDocumentsIndex } from '@/routes/admin/documents';
import { index as adminEnrollmentsIndex } from '@/routes/admin/enrollments';
import { index as faqsIndex } from '@/routes/admin/faqs';
import { index as certificationBodiesIndex } from '@/routes/admin/certification-bodies';
import { index as fieldsIndex } from '@/routes/admin/fields';
import { index as inquiriesIndex } from '@/routes/admin/inquiries';
import { index as messagesIndex } from '@/routes/admin/messages';
import { index as pagesIndex } from '@/routes/admin/pages';
import { index as galleryAlbumsIndex } from '@/routes/admin/gallery/albums';
import { index as menuIndex } from '@/routes/admin/menu';
import { index as adminPartnersIndex } from '@/routes/admin/partners';
import { index as adminPaymentsIndex } from '@/routes/admin/payments';
import { index as myCertificatesIndex } from '@/routes/peserta/certificates';
import { index as postsIndex } from '@/routes/admin/posts';
import { index as schemesIndex } from '@/routes/admin/schemes';
import { index as integrationsIndex } from '@/routes/admin/integrations';
import { index as settingsIndex } from '@/routes/admin/settings';
import { index as taxonomyIndex } from '@/routes/admin/taxonomy';
import { index as testimonialsIndex } from '@/routes/admin/testimonials';
import { index as affiliatesIndex } from '@/routes/admin/affiliates';
import { index as coursesIndex } from '@/routes/admin/courses';
import { index as usersIndex } from '@/routes/admin/users';
import { index as adminMentorsIndex } from '@/routes/admin/mentors';
import { index as kontenIndex } from '@/routes/admin/konten';
import { index as quizzesIndex } from '@/routes/mentor/quizzes';
import { index as gradingIndex } from '@/routes/mentor/grading';
import { dashboard as mentorDashboard } from '@/routes/mentor';
import { index as mentorAssessmentsIndex } from '@/routes/mentor/assessments';
import { index as mentorBatchesIndex } from '@/routes/mentor/batches';
import { index as mentorGradingIndex } from '@/routes/mentor/grading';
import { index as mentorQuizzesIndex } from '@/routes/mentor/quizzes';
import { dashboard as pesertaDashboard } from '@/routes/peserta';
import { index as myCoursesIndex } from '@/routes/peserta/courses';
import { index as enrollmentsIndex } from '@/routes/peserta/enrollments';
import { index as paymentsIndex } from '@/routes/peserta/payments';
import { dashboard as affiliateDashboard } from '@/routes/affiliate';
import { dashboard, home } from '@/routes';
import type { NavGroup, NavItem } from '@/types';
import type { Auth } from '@/types/auth';

/**
 * Navigasi area kerja, disusun per peran lalu dikelompokkan per fungsi.
 *
 * Pengelompokannya mengikuti cara kerja KITA, bukan cara data disimpan:
 * staf yang sedang memverifikasi berkas berada di alur yang sama dengan
 * yang memverifikasi pembayaran dan menerbitkan sertifikat, jadi
 * ketiganya duduk berdekatan — meski masing-masing milik modul berbeda.
 *
 * Dashboard sengaja berdiri sendiri tanpa label di paling atas.
 */
const staffNavGroups: NavGroup[] = [
    {
        items: [
            /*
             * Menunjuk langsung ke halaman perannya, bukan ke /dashboard.
             * Alamat itu hanya pengalih, dan sebuah menu yang menunjuk ke
             * pengalih tidak pernah cocok dengan alamat yang sedang
             * dibuka — akibatnya tidak ada satu pun item yang menyala.
             */
            { title: 'Dashboard', href: adminDashboard(), icon: LayoutGrid },
            { title: 'Pencarian', href: adminSearch(), icon: SearchIcon },
        ],
    },
    {
        // Apa yang ditawarkan KITA, beserta jadwalnya.
        label: 'Katalog & Jadwal',
        items: [
            { title: 'Bidang Pelatihan', href: fieldsIndex(), icon: Layers },
            {
                title: 'Skema Pelatihan',
                href: schemesIndex(),
                icon: GraduationCap,
            },
            {
                title: 'Lembaga Sertifikasi',
                href: certificationBodiesIndex(),
                icon: Stamp,
            },
            {
                title: 'Batch & Jadwal',
                href: batchesIndex(),
                icon: CalendarDays,
            },
            { title: 'Kelas Online', href: coursesIndex(), icon: MonitorPlay },
            /*
             * Kuis dan penilaian esai memakai halaman yang sama dengan
             * mentor. Tanpa pintu masuk di sini, Owner dan Staf tidak
             * akan pernah menemukannya — dan kelas yang skemanya belum
             * punya batch berpengajar tidak akan pernah punya kuis.
             */
            { title: 'Kuis & Soal', href: quizzesIndex(), icon: ListChecks },
            {
                title: 'Penilaian Esai',
                href: gradingIndex(),
                icon: PenLine,
            },
            {
                title: 'Seminar & Event',
                href: adminEventsIndex(),
                icon: CalendarCheck,
            },
        ],
    },
    {
        // Satu alur berurutan: daftar, berkas, bayar, sertifikat.
        label: 'Peserta & Sertifikasi',
        items: [
            {
                title: 'Pendaftaran',
                href: adminEnrollmentsIndex(),
                icon: ClipboardList,
            },
            {
                title: 'Verifikasi Berkas',
                href: adminDocumentsIndex(),
                icon: FileCheck2,
            },
            {
                title: 'Verifikasi Pembayaran',
                href: adminPaymentsIndex(),
                icon: Receipt,
            },
            {
                title: 'Sertifikat',
                href: adminCertificatesIndex(),
                icon: Award,
            },
        ],
    },
    {
        // Yang datang dari luar: permintaan, pesan, dan klien korporat.
        label: 'Korporat & Prospek',
        items: [
            {
                title: 'Permintaan Korporat',
                href: inquiriesIndex(),
                icon: Building2,
            },
            { title: 'Perusahaan', href: companiesIndex(), icon: Factory },
            { title: 'Afiliasi', href: affiliatesIndex(), icon: Share2 },
            { title: 'Pesan Masuk', href: messagesIndex(), icon: Inbox },
        ],
    },
    {
        // Seluruh isi situs publik.
        label: 'Konten Situs',
        items: [
            { title: 'Artikel', href: postsIndex(), icon: Newspaper },
            { title: 'Kategori & Tag', href: taxonomyIndex(), icon: Tags },
            { title: 'Testimoni', href: testimonialsIndex(), icon: Quote },
            { title: 'Mitra', href: adminPartnersIndex(), icon: Handshake },
            { title: 'Galeri', href: galleryAlbumsIndex(), icon: Images },
            { title: 'FAQ', href: faqsIndex(), icon: HelpCircle },
            { title: 'Halaman Statis', href: pagesIndex(), icon: FileText },
            { title: 'Susunan Menu', href: menuIndex(), icon: ListTree },
        ],
    },
];

/**
 * Khusus Owner. Dipisah karena menyangkut akun, kunci integrasi, dan
 * pengaturan yang berlaku untuk seluruh aplikasi.
 */
const ownerNavGroup: NavGroup = {
    label: 'Sistem',
    items: [
        {
            title: 'Laporan',
            href: reportsSummary(),
            icon: ChartNoAxesCombined,
        },
        { title: 'Manajemen Akun', href: usersIndex(), icon: Users },
        {
            /*
             * Ikut Owner, bukan Staf. Tanda asesor yang diatur di halaman
             * ini menentukan siapa yang boleh menetapkan hasil Kompeten,
             * dan dari situlah sertifikat kompetensi terbit.
             */
            title: 'Pengajar',
            href: adminMentorsIndex(),
            icon: UserCog,
        },
        { title: 'Jejak Audit', href: auditIndex(), icon: ScrollText },
        { title: 'Konten Halaman', href: kontenIndex(), icon: FileText },
        { title: 'Integrasi', href: integrationsIndex(), icon: Plug },
        { title: 'Pengaturan Sistem', href: settingsIndex(), icon: Settings2 },
    ],
};

const participantNavGroups: NavGroup[] = [
    {
        items: [
            { title: 'Dashboard', href: pesertaDashboard(), icon: LayoutGrid },
        ],
    },
    {
        label: 'Aktivitas Saya',
        items: [
            {
                title: 'Pelatihan Saya',
                href: enrollmentsIndex(),
                icon: GraduationCap,
            },
            { title: 'Kelas Saya', href: myCoursesIndex(), icon: MonitorPlay },
            {
                title: 'Sertifikat Saya',
                href: myCertificatesIndex(),
                icon: Award,
            },
            { title: 'Pembayaran', href: paymentsIndex(), icon: CreditCard },
        ],
    },
];

const mentorNavGroups: NavGroup[] = [
    {
        items: [
            { title: 'Dashboard', href: mentorDashboard(), icon: LayoutGrid },
        ],
    },
    {
        label: 'Mengajar',
        items: [
            {
                title: 'Batch Saya',
                href: mentorBatchesIndex(),
                icon: CalendarDays,
            },
            {
                /*
                 * Halaman yang sama dengan admin; daftarnya disaring
                 * ke kelas yang dibuat mentor itu sendiri.
                 */
                title: 'Kelas Saya',
                href: coursesIndex(),
                icon: MonitorPlay,
            },
            { title: 'Kuis', href: mentorQuizzesIndex(), icon: ClipboardList },
            {
                title: 'Penilaian',
                href: mentorGradingIndex(),
                icon: FileCheck2,
            },
            {
                title: 'Asesmen',
                href: mentorAssessmentsIndex(),
                icon: BadgeCheck,
            },
        ],
    },
];

/**
 * Muncul untuk siapa pun yang punya profil afiliat, apa pun perannya.
 * Afiliasi bukan peran kelima: seorang peserta maupun mentor dapat
 * sekaligus menjadi afiliat tanpa kehilangan menu aslinya.
 */
const affiliateNavGroup: NavGroup = {
    label: 'Afiliasi',
    items: [
        { title: 'Program Afiliasi', href: affiliateDashboard(), icon: Share2 },
    ],
};

const footerNavItems: NavItem[] = [
    {
        title: 'Lihat Situs Publik',
        href: home(),
        icon: Globe,
    },
];

/**
 * Panduan hanya untuk Owner dan Staf — sama seperti route-nya.
 *
 * Ditaruh di kaki sidebar, bukan di salah satu kelompok: ia bukan menu
 * pekerjaan melainkan tempat bertanya ketika sebuah menu tidak dipahami,
 * dan pertanyaan itu bisa muncul di halaman mana pun.
 */
const panduanNavItem: NavItem = {
    title: 'Panduan',
    href: docsIndex(),
    icon: BookOpen,
};

export function AppSidebar() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const role = auth?.user?.role;

    const baseGroups =
        role === 'owner'
            ? [...staffNavGroups, ownerNavGroup]
            : role === 'staff'
              ? staffNavGroups
              : role === 'mentor'
                ? mentorNavGroups
                : participantNavGroups;

    /*
     * Staf dan Owner sudah punya menu Afiliasi versi pengelola di grup
     * Korporat & Prospek; menambahkan grup afiliat lagi hanya membuat dua
     * pintu ke dua halaman berbeda dengan nama yang sama.
     */
    const navGroups =
        auth?.isAffiliate && role !== 'owner' && role !== 'staff'
            ? [...baseGroups, affiliateNavGroup]
            : baseGroups;

    return (
        <Sidebar collapsible="icon" variant="sidebar">
            <SidebarHeader className="gap-3 px-3 pt-4 pb-2">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="h-auto rounded-xl px-1 hover:bg-transparent"
                        >
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>

                {/*
                    Papan nama sistem, meniru kartu identitas di kepala
                    sidebar rujukan. Isinya bukan hiasan: staf yang
                    menangani beberapa sistem sekaligus perlu tahu sedang
                    membuka yang mana.
                */}
                <div className="shadow-ds flex items-center gap-3 rounded-xl bg-gradient-to-br from-ds-blue-600 to-ds-blue-700 px-3 py-3 text-white group-data-[collapsible=icon]:hidden">
                    <span className="grid size-8 shrink-0 place-items-center rounded-lg bg-white/15">
                        <GraduationCap className="size-4" aria-hidden />
                    </span>
                    <span className="grid min-w-0">
                        <span className="truncate text-[13px] leading-tight font-bold">
                            Area Kerja
                        </span>
                        <span className="truncate text-[11px] leading-tight text-white/70">
                            Sistem Manajemen Pelatihan
                        </span>
                    </span>
                </div>
            </SidebarHeader>

            <SidebarContent>
                <NavMain groups={navGroups} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter
                    items={
                        role === 'owner' || role === 'staff'
                            ? [panduanNavItem, ...footerNavItems]
                            : footerNavItems
                    }
                    className="mt-auto"
                />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
