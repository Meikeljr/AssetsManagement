import type { Auth, Flash } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            appName: string;
            auth: Auth;
            flash: Flash;
            [key: string]: unknown;
        };
    }
}
