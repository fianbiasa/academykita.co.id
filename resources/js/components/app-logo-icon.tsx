/**
 * Lambang KITA.
 *
 * Sebelumnya berisi jalur SVG lambang Laravel bawaan starter kit, dan
 * lambang itu masih terpasang di halaman masuk — halaman pertama yang
 * dilihat peserta yang hendak mendaftar.
 *
 * Berupa <img>, bukan SVG, karena berkas lambang resminya PNG. Kelas
 * pewarnaan seperti `fill-current` karena itu tidak lagi berarti dan
 * sudah dilepas dari pemanggilnya.
 */
export default function AppLogoIcon({ className }: { className?: string }) {
    return (
        <img
            src="/images/kita-mark.png"
            alt=""
            width={64}
            height={64}
            className={className}
        />
    );
}
