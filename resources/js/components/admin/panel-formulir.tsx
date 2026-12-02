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
/**
 * Menggulirkan elemennya ke tengah layar dan memindahkan fokus papan
 * ketik ke kolom pertama yang dapat diisi.
 *
 * Dipisahkan dari PanelFormulir karena sebagian formulir sudah punya
 * pembungkus dan judulnya sendiri — membungkusnya sekali lagi akan
 * menggandakan judul dan menumpuk kartu di dalam kartu.
 */
export function useGulirKeFormulir<T extends HTMLElement>(
    anakKunci?: string | number,
    gulirSaatMuncul = true,
) {
    const elemenRef = useRef<T>(null);
    const sudahPernahPasang = useRef(false);

    useEffect(() => {
        const elemen = elemenRef.current;
        const pertamaKali = !sudahPernahPasang.current;
        sudahPernahPasang.current = true;

        if (!elemen || (pertamaKali && !gulirSaatMuncul)) {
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
    }, [anakKunci, gulirSaatMuncul]);

    return elemenRef;
}

export function PanelFormulir({
    judul,
    anakKunci,
    gulirSaatMuncul = true,
    tingkatJudul = 2,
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
    /**
     * Panel yang SELALU terpasang — bukan yang muncul saat tombol
     * ditekan — harus mematikan ini. Tanpa itu halaman menggulir
     * sendiri dan merebut fokus papan ketik begitu dimuat, padahal
     * pengguna belum meminta apa pun.
     */
    gulirSaatMuncul?: boolean;
    /** Ikut hierarki judul halaman; 3 bila panelnya bersarang di bawah h2. */
    tingkatJudul?: 2 | 3;
    children: React.ReactNode;
}) {
    const panel = useGulirKeFormulir<HTMLElement>(anakKunci, gulirSaatMuncul);

    const Judul = tingkatJudul === 3 ? 'h3' : 'h2';

    return (
        <section
            ref={panel}
            aria-label={judul}
            className={`${surface.card} p-5`}
        >
            <Judul
                className={
                    tingkatJudul === 3
                        ? 'text-sm font-semibold'
                        : text.sectionTitle
                }
            >
                {judul}
            </Judul>
            {children}
        </section>
    );
}
