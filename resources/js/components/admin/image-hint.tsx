/**
 * Petunjuk ukuran di bawah kolom unggahan gambar.
 *
 * Angkanya bukan anjuran umum: tiap ukuran diambil dari rasio yang
 * benar-benar dipakai halaman publik yang menampilkannya. Tanpa petunjuk
 * ini, staf mengunggah foto potret dari ponsel ke kolom yang dirender
 * sebagai kotak 16:9 — dan separuh gambarnya terpotong tanpa ada yang
 * memberi tahu.
 *
 * Rasionya tidak dihitung dan ditampilkan sendiri: 1200 × 630 menghasilkan
 * "40:21", yang benar tetapi tidak membantu siapa pun. Ukuran pikselnya
 * sudah cukup untuk dipakai langsung di alat penyunting gambar.
 */
export function ImageHint({
    lebar,
    tinggi,
    maksMb,
    catatan,
}: {
    lebar: number;
    tinggi: number;
    maksMb: number;
    catatan?: string;
}) {
    return (
        <p className="text-xs text-muted-foreground">
            JPG, PNG, atau WebP. Ukuran terbaik {lebar} × {tinggi} piksel.
            Maksimal {maksMb} MB.
            {catatan ? ` ${catatan}` : ''}
        </p>
    );
}
