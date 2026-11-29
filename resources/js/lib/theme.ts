/**
 * Token tampilan area kerja (peserta, mentor, admin).
 *
 * SELURUH gaya visual yang berulang dikumpulkan di sini. Mengganti arah
 * desain cukup dengan menyunting berkas ini — bukan menyisir puluhan
 * komponen satu per satu.
 *
 * Catatan: nilai saat ini mengikuti identitas KITA dari company profile
 * (navy, lime, sky). Menunggu referensi desain untuk disesuaikan.
 */

export const surface = {
    /** Panel utama: kartu, tabel, form. */
    card: 'rounded-xl border bg-card',
    /** Panel sekunder di dalam panel lain. */
    inset: 'rounded-lg border bg-muted/40',
    /** Panel penekanan, dipakai untuk instruksi pembayaran. */
    highlight: 'rounded-xl border border-kita-green-300 bg-kita-green-100/50',
} as const;

export const text = {
    pageTitle: 'text-xl font-semibold',
    sectionTitle: 'text-base font-semibold',
    label: 'text-xs font-medium text-muted-foreground',
    muted: 'text-sm text-muted-foreground',
    mono: 'font-mono text-xs',
} as const;

export const layout = {
    page: 'flex flex-col gap-6 p-4',
    section: 'space-y-4',
    formGrid: 'grid gap-4 sm:grid-cols-2',
} as const;

/**
 * Warna lencana status. Dipetakan dari makna, bukan dari nama status,
 * sehingga status baru cukup ditambahkan ke peta di bawah.
 */
export type Tone = 'neutral' | 'info' | 'success' | 'warning' | 'danger';

export const ENROLLMENT_TONE: Record<string, Tone> = {
    draft: 'neutral',
    pending_documents: 'warning',
    pending_payment: 'warning',
    paid: 'info',
    verified: 'success',
    active: 'success',
    completed: 'neutral',
    cancelled: 'danger',
    refunded: 'danger',
};

export const PAYMENT_TONE: Record<string, Tone> = {
    pending: 'warning',
    awaiting_verification: 'info',
    paid: 'success',
    expired: 'neutral',
    failed: 'danger',
    refunded: 'danger',
    cancelled: 'neutral',
};

export const REVIEW_TONE: Record<string, Tone> = {
    pending: 'warning',
    approved: 'success',
    rejected: 'danger',
};

export const CERTIFICATE_TONE: Record<string, Tone> = {
    draft: 'neutral',
    issued: 'success',
    revoked: 'danger',
    expired: 'warning',
};
