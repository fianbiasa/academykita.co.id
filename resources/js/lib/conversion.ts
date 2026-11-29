/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

interface Conversion {
    amount: number;
    orderId: string;
}

type ConversionQueue = unknown[][];

/**
 * Melaporkan satu konversi ke kirim.id dari sisi peramban.
 *
 * Mendorong ke antrean global adalah pola resmi kirim.js: skripnya dimuat
 * async dan menguras antrean setelah siap, sehingga pemanggilan lebih awal
 * tidak hilang. Bila kode pelacakan belum diisi di /admin/integrasi,
 * skripnya tidak ikut dirender dan panggilan ini tidak berefek apa pun.
 *
 * Laporan dari peramban lebih akurat daripada dari server karena membawa
 * penanda pesan yang benar-benar diklik peserta. Sisi server tetap
 * melaporkan ulang dengan `order_id` yang sama; kirim.id tidak menghitung
 * `order_id` yang sama dua kali.
 */
export function reportConversion({ amount, orderId }: Conversion): void {
    if (typeof window === 'undefined' || !Number.isFinite(amount)) {
        return;
    }

    const scope = window as typeof window & { kirim?: ConversionQueue };

    scope.kirim = scope.kirim ?? [];
    scope.kirim.push([
        'conversion',
        { amount: Math.round(amount), order_id: orderId },
    ]);
}
