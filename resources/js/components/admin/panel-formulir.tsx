import { useEffect, useRef } from 'react';
import { surface, text } from '@/lib/theme';

/**
 * Panel formulir yang muncul di ATAS daftar, bukan di bawahnya.
 *
 * Sebelumnya panel Tambah dan Ubah dirender sesudah tabel dan paginasi.
 * Pada daftar sepanjang satu halaman penuh — apalagi ratusan baris —
 * menekan "Tambah" tidak mengubah apa pun yang terlihat: formulirnya
 * lahir di luar layar, dan tombolnya tampak tidak berfungsi sampai
 * pengguna menggulir sendiri sampai habis.
 *
 * Letaknya di atas saja belum cukup. Tombol "Ubah" ada di setiap baris,
 * sehingga menekannya pada baris ke-50 memindahkan formulir ke luar
 * layar di arah sebaliknya. Karena itu panel ini menggulirkan dirinya
 * ke tengah layar dan memindahkan fokus papan ketik ke kolom pertama
 * begitu terbuka — yang sekaligus membuatnya terbaca pembaca layar,
 * bukan sekadar muncul diam-diam.
 *
 * Penggulirannya mengikuti `prefers-reduced-motion`: gerak yang
 * meluncur sendiri dapat memicu pusing dan mual bagi sebagian orang.
 */
export function PanelFormulir({
    judul,
    anakKunci,
    children,
}: {
    judul: string;
    /**
     * Berganti nilai berarti panelnya berpindah sasaran — misalnya
     * menekan "Ubah" pada baris lain selagi panelnya sudah terbuka.
     * Tanpa ini perpindahan itu tidak menggulirkan apa pun, karena
     * panelnya memang tidak baru dipasang.
     */
    anakKunci?: string | number;
    children: React.ReactNode;
}) {
    const panel = useRef<HTMLElement>(null);

    useEffect(() => {
        const elemen = panel.current;

        if (!elemen) {
            return;
        }

        const kurangiGerak = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;

        elemen.scrollIntoView({
            behavior: kurangiGerak ? 'auto' : 'smooth',
            block: 'center',
        });

        /*
            Kolom pertama yang benar-benar dapat diisi. Kolom tersembunyi
            dan kolom mati dilewati — memfokuskan salah satunya
            memindahkan kursor ke tempat yang tidak dapat diketik, dan
            pengguna papan ketik harus mencarinya sendiri.
        */
        const pertama = elemen.querySelector<HTMLElement>(
            'input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled])',
        );

        pertama?.focus({ preventScroll: true });
    }, [anakKunci]);

    return (
        <section
            ref={panel}
            aria-label={judul}
            className={`${surface.card} p-5`}
        >
            <h2 className={`${text.sectionTitle}`}>{judul}</h2>
            {children}
        </section>
    );
}
