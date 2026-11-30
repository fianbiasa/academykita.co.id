export type UserRole = 'owner' | 'staff' | 'mentor' | 'participant';

export type User = {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    phone?: string | null;
    job_title?: string | null;
    is_active?: boolean;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    /**
     * Benar bila akun ini punya profil afiliat — dasar munculnya menu
     * Afiliasi. Bukan peran: satu akun dapat sekaligus menjadi peserta
     * atau mentor dan afiliat.
     */
    isAffiliate?: boolean;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
