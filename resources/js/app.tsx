import { createInertiaApp } from '@inertiajs/react';
import { health } from '@/routes/api';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void fetch(health().url, { headers: { Accept: 'application/json' } }).catch(() => undefined);

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    progress: {
        color: '#4B5563',
    },
});
