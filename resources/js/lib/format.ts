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

export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date(value));
}

export function formatDateRange(start: string, end: string): string {
    const startDate = new Date(start);
    const endDate = new Date(end);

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
