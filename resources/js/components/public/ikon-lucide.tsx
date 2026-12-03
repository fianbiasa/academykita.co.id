import { HardHat, type LucideIcon } from 'lucide-react';
import { DynamicIcon, iconNames, type IconName } from 'lucide-react/dynamic';

/** Apakah teks ini benar-benar nama ikon Lucide yang ada. */
export function adalahNamaIkon(
    nama: string | null | undefined,
): nama is IconName {
    return (
        typeof nama === 'string' &&
        (iconNames as readonly string[]).includes(nama)
    );
}

/**
 * Ikon Lucide yang dipilih lewat namanya, bukan lewat impor.
 *
 * Nama ikon disimpan di basis data dan diketik staf di halaman admin
 * (`hard-hat`, `zap`, `construction` — gaya kebab, persis seperti di
 * lucide.dev). Mengimpor ikonnya satu per satu mustahil untuk nilai yang
 * baru diketahui saat halaman berjalan, dan mengimpor seluruh pustaka
 * berarti menyeret ratusan kilobita ikon yang tak pernah dipakai ke
 * dalam bundel halaman depan.
 *
 * DynamicIcon memuat satu berkas ikon sesuai permintaan. Selama berkas
 * itu belum tiba — dan selamanya, bila namanya ternyata keliru — yang
 * tampil adalah ikon cadangan. Kartunya karena itu tidak pernah kosong,
 * dan salah ketik di halaman admin tidak pernah melubangi halaman depan.
 */
export function IkonLucide({
    nama,
    className,
    cadangan: Cadangan = HardHat,
}: {
    nama: string | null | undefined;
    className?: string;
    cadangan?: LucideIcon;
}) {
    if (!adalahNamaIkon(nama)) {
        return <Cadangan className={className} aria-hidden />;
    }

    return (
        <DynamicIcon
            name={nama}
            className={className}
            aria-hidden
            /*
             * fallback dirender DynamicIcon tanpa prop apa pun, sehingga
             * className harus ikut lewat closure ini — dilewatkan
             * langsung, ikonnya muncul tanpa ukuran dan warna.
             */
            fallback={() => <Cadangan className={className} aria-hidden />}
        />
    );
}
