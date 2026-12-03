import { activeLocale, t } from '@/lib/i18n';

/**
 * Pemformatan nilai yang dipakai di seluruh halaman publik.
 *
 * Bahasa dan teksnya datang dari lib/i18n.ts, bukan ditulis di sini:
 * berkas ini bukan komponen dan tidak dapat memanggil hook, sementara
 * nama bulan dan kata "Kuota penuh" tetap harus ikut berganti bahasa.
 */

/**
 * Tag BCP 47 untuk Intl — 'id-ID' atau 'en-US'.
 */
function tag(): string {
    return activeLocale().tag;
}

export function formatRupiah(
    value: string | number | null | undefined,
): string {
    if (value === null || value === undefined || value === '') {
        return t('format.price_on_request');
    }

    const numeric =
        typeof value === 'string' ? Number.parseFloat(value) : value;

    if (Number.isNaN(numeric)) {
        return t('format.price_on_request');
    }

    /*
     * Mata uangnya tetap IDR apa pun bahasanya — harganya memang dalam
     * rupiah. Yang berganti hanya penulisan pemisah ribuan dan letak
     * lambangnya, dan itu memang urusan locale-nya.
     */
    return new Intl.NumberFormat(tag(), {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(numeric);
}

/**
 * Mengubah "2026-12-21" atau "2026-12-21 09:00:00" menjadi objek Date
 * pada tengah malam waktu lokal.
 *
 * TIDAK memakai `new Date(teks)` karena untuk tanggal polos JavaScript
 * menafsirkannya sebagai tengah malam UTC, lalu menampilkannya menurut
 * zona pembaca — di zona negatif tanggalnya mundur sehari, sehingga
 * pelatihan 21 Desember tampil sebagai 20 Desember. Konstruktor
 * berkomponen di bawah selalu waktu lokal dan tidak punya cara gagal
 * seperti itu.
 */
function parseLocalDate(value: string): Date | null {
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value);

    if (!match) {
        return null;
    }

    return new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
}

export function formatDate(value: string | null | undefined): string {
    const date = value ? parseLocalDate(value) : null;

    if (!date) {
        return '-';
    }

    return new Intl.DateTimeFormat(tag(), {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(date);
}

export function formatDateRange(start: string, end: string): string {
    const startDate = parseLocalDate(start);
    const endDate = parseLocalDate(end);

    if (!startDate || !endDate) {
        return formatDate(start);
    }

    const sameMonth =
        startDate.getMonth() === endDate.getMonth() &&
        startDate.getFullYear() === endDate.getFullYear();

    if (sameMonth) {
        const day = new Intl.DateTimeFormat(tag(), { day: 'numeric' }).format(
            startDate,
        );

        return `${day}–${formatDate(end)}`;
    }

    return `${formatDate(start)} – ${formatDate(end)}`;
}

/**
 * Teks sisa kuota. Angka kecil sengaja ditonjolkan karena mendorong keputusan.
 */
export function seatLabel(seatsLeft: number, quota: number): string {
    if (seatsLeft === 0) {
        return t('format.seats_full');
    }

    if (seatsLeft <= 3) {
        return t('format.seats_left', { count: seatsLeft });
    }

    return t('format.seats_available', { left: seatsLeft, total: quota });
}

/**
 * Ukuran berkas dalam megabita, mis. "12,5 MB".
 *
 * Selalu MB, tidak pernah KB atau GB: angkanya hanya dipakai untuk
 * diadu dengan batas unggahan, yang juga ditulis dalam MB. Berpindah
 * satuan di tengah perbandingan justru menyulitkan pembacanya.
 */
export function formatMb(bytes: number): string {
    const mb = new Intl.NumberFormat(tag(), {
        maximumFractionDigits: 1,
    }).format(bytes / (1024 * 1024));

    return `${mb} MB`;
}

/**
 * Nama bulan beserta tahunnya, mis. "Desember 2026" / "December 2026".
 */
export function formatMonthYear(date: Date): string {
    return new Intl.DateTimeFormat(tag(), {
        month: 'long',
        year: 'numeric',
    }).format(date);
}

/**
 * Singkatan nama hari untuk kepala tabel kalender, dimulai dari Senin.
 *
 * Dibangkitkan dari Intl, bukan ditulis sebagai daftar tetap: daftar
 * tetap hanya benar dalam satu bahasa, dan menambahkannya ke kamus
 * berarti menyalin ulang tujuh nama hari yang sudah dimiliki peramban.
 *
 * 2024-01-01 adalah hari Senin — dipakai semata sebagai titik awal yang
 * diketahui, bukan sebagai tanggal yang ditampilkan.
 */
export function weekdayLabels(): string[] {
    const formatter = new Intl.DateTimeFormat(tag(), { weekday: 'short' });

    return Array.from({ length: 7 }, (_, offset) =>
        formatter.format(new Date(2024, 0, 1 + offset)),
    );
}
