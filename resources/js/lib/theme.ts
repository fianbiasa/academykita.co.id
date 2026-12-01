/**
 * Token tampilan area kerja (peserta, mentor, admin).
 *
 * SELURUH gaya visual yang berulang dikumpulkan di sini. Mengganti arah
 * desain cukup dengan menyunting berkas ini — bukan menyisir puluhan
 * komponen satu per satu.
 *
 * Arah desainnya: latar biru-abu yang sangat terang, kartu putih
 * bersudut besar, garis tepi nyaris tak terlihat, dan biru terang
 * sebagai aksen tunggal. Navy dan hijau KITA tetap memerintah situs
 * publik; di sini keduanya turun pangkat menjadi aksen situasional,
 * sebab navy terlalu gelap dan hijau terlalu kuat untuk layar yang
 * ditatap staf berjam-jam.
 *
 * Nilai warnanya ada di resources/css/app.css sebagai token `ds-*`.
 */

export const surface = {
    /** Panel utama: kartu, tabel, form. */
    card: 'rounded-2xl border border-ds-line bg-white shadow-ds',
    /** Panel sekunder di dalam panel lain. */
    inset: 'rounded-xl border border-ds-line bg-ds-canvas',
    /** Panel penekanan, dipakai untuk instruksi pembayaran. */
    highlight: 'rounded-2xl border border-ds-blue-200 bg-ds-blue-50',
    /** Kartu yang dapat diklik: tepinya menguat saat disentuh kursor. */
    interactive:
        'rounded-2xl border border-ds-line bg-white shadow-ds transition-all hover:border-ds-blue-200 hover:shadow-ds-lift',
} as const;

export const text = {
    pageTitle: 'text-xl font-bold tracking-tight text-ds-ink',
    sectionTitle: 'text-[15px] font-bold text-ds-ink',
    label: 'text-xs font-semibold tracking-wide text-ds-ink-faint uppercase',
    muted: 'text-[13px] text-ds-ink-soft',
    mono: 'font-mono text-xs text-ds-ink-soft',
    /** Angka besar pada kartu ringkasan. */
    stat: 'text-[28px] leading-none font-bold tracking-tight text-ds-ink tabular-nums',
} as const;

export const layout = {
    page: 'flex flex-col gap-5 p-4 sm:p-6',
    section: 'space-y-4',
    formGrid: 'grid gap-4 sm:grid-cols-2',
    /**
     * Halaman form: dibatasi lebarnya lalu dipusatkan.
     *
     * Form yang dibiarkan selebar layar melahirkan kolom sepanjang 1.400
     * piksel untuk mengetik sebuah kode batch. Dibatasi saja tidak cukup:
     * tanpa dipusatkan, seluruh sisa ruang menumpuk di satu sisi dan
     * halamannya tampak berat sebelah.
     */
    formPage: 'mx-auto w-full max-w-4xl',
} as const;

/**
 * Keping ikon pastel — latar terang dengan ikon gelap senada.
 *
 * Dipakai berulang di kartu ringkasan, pintasan, dan daftar
 * pemberitahuan. Pasangan latar dan tintanya sudah diperiksa mencapai
 * 4.5:1, jadi jangan dipasangkan silang.
 */
export const chip = {
    blue: 'bg-ds-blue-50 text-ds-blue-600',
    mint: 'bg-ds-mint text-ds-mint-ink',
    violet: 'bg-ds-violet text-ds-violet-ink',
    amber: 'bg-ds-amber text-ds-amber-ink',
    rose: 'bg-ds-rose text-ds-rose-ink',
} as const;

export type ChipTone = keyof typeof chip;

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
