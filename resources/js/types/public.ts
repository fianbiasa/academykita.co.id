export interface CompanyInfo {
    name: string;
    shortName: string;
    legalName: string;
    operationalStatus: string;
    tagline: string;
    ahuNumber: string;
    nib: string;
    npwp: string;
    address: string;
    email: string;
    whatsapp: string;
    phones: { name: string; phone: string }[];
    instagram: string;
    facebook: string | null;
    linkedin: string | null;
    bankName: string;
    bankAccountNumber: string;
    bankAccountName: string;
}

export interface SchemeCard {
    code: string;
    name: string;
    nameEn: string | null;
    slug: string;
    summary: string | null;
    thumbnailPath: string | null;
    durationDays: number | null;
    certificationBody: string | null;
    /**
     * Harga terendah di antara batch yang masih terjadwal — bukan
     * `training_schemes.base_price`. Null berarti tidak ada batch
     * terjadwal, dan yang ditampilkan adalah ajakan menghubungi KITA.
     */
    startingPrice: number | null;
    openBatchesCount?: number;
    field: { name: string; slug: string } | null;
}

export interface BatchCard {
    code: string;
    schemeName: string;
    schemeSlug: string;
    fieldName?: string | null;
    startDate: string;
    endDate: string;
    locationName: string | null;
    deliveryMode: string;
    price: string;
    seatsLeft: number;
    quota: number;
    acceptsRegistration: boolean;
}

export interface PostCard {
    title: string;
    slug: string;
    excerpt: string | null;
    coverPath: string | null;
    isVideo: boolean;
    publishedAt: string | null;
    readingMinutes: number | null;
    category: { name: string; slug: string } | null;
}

export interface Paginated<T> {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
}
