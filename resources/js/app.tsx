import { createInertiaApp, router } from '@inertiajs/react';
import { lazy, Suspense } from 'react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { configureI18n } from '@/lib/i18n';
import { configureMedia } from '@/lib/media';

/*
 * Layout area kerja dimuat saat dibutuhkan, bukan diimpor dari titik
 * masuk.
 *
 * AppLayout menarik AppSidebar, dan AppSidebar menarik definisi route
 * SELURUH area kerja — admin, mentor, peserta. Diimpor statis di sini,
 * semua itu ikut terkirim kepada tamu yang hanya membuka beranda: 100 KB
 * terkompresi yang tidak akan pernah dipakainya.
 *
 * Halaman area kerja sendiri tetap mengimpor layoutnya secara statis di
 * berkas masing-masing, jadi bagi mereka tidak ada permintaan tambahan.
 */
const AppLayout = lazy(() => import('@/layouts/app-layout'));
const AuthLayout = lazy(() => import('@/layouts/auth-layout'));
const SettingsLayout = lazy(() => import('@/layouts/settings/layout'));

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    // Halaman publik menerima judul lengkap dari server — sudah termasuk
    // nama situs — sehingga menambahkannya lagi di sini menghasilkan akhiran
    // ganda. Halaman area kerja tetap dapat akhirannya seperti semula.
    title: (title, page) => {
        if (!title) {
            return appName;
        }

        return page?.props?.seo ? title : `${title} - ${appName}`;
    },
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app, { page }) {
        /*
         * Menyalin bahasa dan kamus aktif ke state modul lib/i18n.ts,
         * yang dibaca pemformat angka dan tanggal di lib/format.ts.
         * Komponen membacanya sendiri lewat usePage(); yang perlu
         * disalin hanyalah bagi kode di luar React.
         */
        configureI18n(page.props);
        configureMedia(page.props);

        return (
            <TooltipProvider delayDuration={0}>
                {/*
                    Dibutuhkan karena layout di atas dimuat malas. Tanpa
                    fallback apa pun: layoutnya datang bersama berkas
                    halamannya sendiri, jadi penundaannya hampir selalu nol
                    dan sebuah pemuat justru berkedip tanpa guna.
                */}
                <Suspense fallback={null}>{app}</Suspense>
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});

/*
 * Kunjungan berikutnya membawa prop halaman baru, termasuk kamus yang
 * diingat klien sebagai once prop. State modul di atas ikut disegarkan
 * agar pemformat tidak tertinggal di bahasa halaman pertama.
 */
router.on('success', (event) => {
    configureI18n(event.detail.page.props);
    configureMedia(event.detail.page.props);
});
