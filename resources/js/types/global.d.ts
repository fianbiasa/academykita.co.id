import type { Auth } from '@/types/auth';
import type { Dictionary, LocaleProp } from '@/lib/i18n';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            locale: LocaleProp;
            translations: Dictionary;
            [key: string]: unknown;
        };
    }
}
