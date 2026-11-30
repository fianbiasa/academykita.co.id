/**
 * Pemformatan nilai yang dipakai di seluruh halaman publik.
 */

export function formatRupiah(
    value: string | number | null | undefined,
): string {
    if (value === null || value === undefined || value === '') {
        return 'Hubungi kami';
    }

    const numeric =
        typeof value === 'string' ? Number.parseFloat(value) : value;

    if (Number.isNaN(numeric)) {
        return 'Hubungi kami';
    }

    return new Intl.NumberFormat('id-ID', {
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

    return new Intl.DateTimeFormat('id-ID', {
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
        const day = new Intl.DateTimeFormat('id-ID', { day: 'numeric' }).format(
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
        return 'Kuota penuh';
    }

    if (seatsLeft <= 3) {
        return `Sisa ${seatsLeft} kursi`;
    }

    return `${seatsLeft} dari ${quota} kursi tersedia`;
}
