import { usePage } from '@inertiajs/react';

/**
 * Kamus antarmuka seperti yang dikirim server: bentuknya sama persis
 * dengan lang/{id,en}/ui.php, termasuk kedalaman sarangnya.
 */
export type Dictionary = { [key: string]: string | Dictionary };

export interface LocaleOption {
    value: string;
    label: string;
    short: string;
    url: string;
}

export interface LocaleProp {
    current: string;
    /** Tag BCP 47, untuk atribut `lang` dan untuk Intl di peramban. */
    tag: string;
    available: LocaleOption[];
}

export type Replacements = Record<string, string | number>;

interface I18nProps {
    locale: LocaleProp;
    translations: Dictionary;
    [key: string]: unknown;
}

/**
 * Bahasa aktif di luar React.
 *
 * Pemformat angka dan tanggal (lib/format.ts) bukan komponen dan tidak
 * dapat memanggil hook, tetapi tetap perlu tahu bahasa yang sedang
 * dipakai. Nilainya ditetapkan sekali di titik masuk aplikasi dan
 * diperbarui pada setiap kunjungan Inertia, sehingga tidak pernah
 * berbeda dari yang dilihat komponen lewat usePage().
 *
 * Aman sebagai state tingkat modul karena SSR tidak aktif di aplikasi
 * ini — satu proses peramban hanya pernah menampilkan satu pengunjung.
 */
let active: I18nProps = {
    locale: { current: 'id', tag: 'id-ID', available: [] },
    translations: {},
};

/**
 * Menerima prop halaman apa adanya dan hanya memakainya bila kedua kunci
 * yang dibutuhkan benar-benar ada. Prop halaman datang dari server dan
 * bentuknya tidak dijamin oleh pengetik mana pun di sisi klien.
 */
export function configureI18n(props: Record<string, unknown>): void {
    const locale = props.locale as LocaleProp | undefined;
    const translations = props.translations as Dictionary | undefined;

    if (!locale?.tag || !translations) {
        return;
    }

    active = { locale, translations };
}

export function activeLocale(): LocaleProp {
    return active.locale;
}

/**
 * Mengambil satu teks dari kamus.
 *
 * Kunci yang tidak ditemukan dikembalikan apa adanya, bukan sebagai teks
 * kosong: `nav.schemes` yang tampak di tengah halaman langsung terlihat
 * salah, sedangkan ruang kosong justru menyamar sebagai rancangan.
 */
export function translate(
    dictionary: Dictionary,
    key: string,
    replacements?: Replacements,
): string {
    let node: string | Dictionary | undefined = dictionary;

    for (const segment of key.split('.')) {
        if (typeof node !== 'object') {
            return key;
        }

        node = node[segment];
    }

    if (typeof node !== 'string') {
        return key;
    }

    if (!replacements) {
        return node;
    }

    /*
     * Pengganti ditulis `:nama`, mengikuti gaya Laravel, supaya berkas
     * lang-nya tetap dapat dipakai `__()` di sisi server tanpa diubah.
     *
     * Satu lintasan regex, BUKAN replaceAll per pengganti. Yang kedua
     * memperlakukan `:to` sebagai awalan `:total`: "Showing :from–:to of
     * :total" menjadi "Showing 1–12 of 12tal" karena `:to` disulih lebih
     * dahulu dan memakan empat huruf pertama kunci berikutnya. Regex di
     * bawah mencocokkan nama pengganti secara utuh, sehingga urutannya
     * tidak lagi menentukan apa pun.
     *
     * Pengganti yang tidak dikenal dibiarkan apa adanya — `:nama` yang
     * tersisa di layar menandakan pemanggil lupa mengirimkannya, dan itu
     * lebih mudah dilihat daripada ruang kosong.
     */
    return node.replace(/:([A-Za-z_][A-Za-z0-9_]*)/g, (whole, name: string) =>
        Object.hasOwn(replacements, name) ? String(replacements[name]) : whole,
    );
}

/**
 * Teks antarmuka di dalam komponen.
 *
 * Membaca prop halaman, bukan state modul di atas, supaya komponennya
 * ikut dirender ulang saat kamusnya berganti.
 */
export function useTranslation(): {
    t: (key: string, replacements?: Replacements) => string;
    locale: LocaleProp;
} {
    const { translations, locale } = usePage<I18nProps>().props;

    return {
        t: (key, replacements) =>
            translate(translations ?? {}, key, replacements),
        locale: locale ?? active.locale,
    };
}

/**
 * Teks antarmuka di luar komponen — hanya untuk helper seperti
 * lib/format.ts. Di dalam komponen, pakai useTranslation().
 */
export function t(key: string, replacements?: Replacements): string {
    return translate(active.translations, key, replacements);
}
