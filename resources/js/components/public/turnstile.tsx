import { usePage } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import InputError from '@/components/input-error';

const SKRIP =
    'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';

declare global {
    interface Window {
        turnstile?: {
            render: (
                el: HTMLElement,
                opts: {
                    sitekey: string;
                    theme?: 'auto' | 'light' | 'dark';
                    language?: string;
                    callback?: (token: string) => void;
                    'expired-callback'?: () => void;
                    'error-callback'?: () => void;
                },
            ) => string;
            remove: (id: string) => void;
        };
    }
}

/**
 * Memuat skrip Turnstile sekali saja untuk seluruh halaman.
 *
 * Dua formulir pada satu halaman — atau satu formulir yang dirender
 * ulang — tidak boleh menyisipkan <script> yang sama dua kali: salinan
 * kedua menimpa antrean render milik salinan pertama, dan widget yang
 * sudah tampil berhenti mengirim tokennya.
 */
let pemuatan: Promise<void> | null = null;

function muatSkrip(): Promise<void> {
    if (window.turnstile) {
        return Promise.resolve();
    }

    pemuatan ??= new Promise<void>((resolve, reject) => {
        const ada = document.querySelector<HTMLScriptElement>(
            `script[src="${SKRIP}"]`,
        );

        if (ada) {
            ada.addEventListener('load', () => resolve());
            ada.addEventListener('error', () => reject());

            return;
        }

        const el = document.createElement('script');
        el.src = SKRIP;
        el.async = true;
        el.defer = true;
        el.addEventListener('load', () => resolve());
        el.addEventListener('error', () => reject());
        document.head.appendChild(el);
    });

    return pemuatan;
}

/**
 * Penyaring bot Cloudflare Turnstile.
 *
 * Tidak merender apa pun ketika Turnstile belum dinyalakan di
 * Pengaturan, sehingga formulirnya berjalan persis seperti sebelumnya
 * selama kuncinya belum dipasang — termasuk di lingkungan pengembangan.
 *
 * Tokennya dikirim lewat <input type="hidden"> dengan nama yang sama
 * seperti yang dibaca Turnstile::FIELD di server, sehingga formulir
 * cukup menyisipkan komponen ini tanpa mengubah cara kirimnya.
 */
export function Turnstile({ error }: { error?: string }) {
    const { turnstile, locale } = usePage<{
        turnstile?: { enabled: boolean; siteKey: string };
        locale?: { current?: string };
    }>().props;

    const wadah = useRef<HTMLDivElement>(null);
    const token = useRef<HTMLInputElement>(null);

    const aktif = turnstile?.enabled === true && turnstile.siteKey !== '';
    const siteKey = turnstile?.siteKey ?? '';
    const bahasa = locale?.current === 'en' ? 'en' : 'id';

    useEffect(() => {
        if (!aktif) {
            return;
        }

        let idWidget: string | null = null;
        let dibuang = false;

        void muatSkrip()
            .then(() => {
                if (dibuang || !wadah.current || !window.turnstile) {
                    return;
                }

                idWidget = window.turnstile.render(wadah.current, {
                    sitekey: siteKey,
                    theme: 'auto',
                    language: bahasa,
                    callback: (nilai) => {
                        if (token.current) {
                            token.current.value = nilai;
                        }
                    },
                    /*
                        Token Turnstile kedaluwarsa setelah beberapa
                        menit. Mengosongkannya di sini membuat server
                        menolak dengan pesan yang dapat dibaca, alih-alih
                        meloloskan token mati yang sudah tidak berarti
                        apa-apa.
                    */
                    'expired-callback': () => {
                        if (token.current) {
                            token.current.value = '';
                        }
                    },
                    'error-callback': () => {
                        if (token.current) {
                            token.current.value = '';
                        }
                    },
                });
            })
            .catch(() => {
                /*
                    Skripnya gagal dimuat — pemblokir iklan, jaringan
                    kantor yang menyaring domain Cloudflare, atau
                    sambungan putus. Dibiarkan diam: kolom tersembunyi
                    tetap kosong, server menolaknya, dan pesan galatnya
                    muncul di formulir seperti galat validasi lain.
                */
            });

        return () => {
            dibuang = true;

            if (idWidget !== null) {
                window.turnstile?.remove(idWidget);
            }
        };
    }, [aktif, siteKey, bahasa]);

    if (!aktif) {
        return null;
    }

    return (
        <div className="grid gap-1.5">
            <div ref={wadah} />
            <input ref={token} type="hidden" name="cf-turnstile-response" />
            <InputError message={error} />
        </div>
    );
}
