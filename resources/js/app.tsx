import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import type { ComponentType } from 'react';
import '@fontsource-variable/inter';
import '../css/app.css';

const pages = import.meta.glob<{ default: ComponentType<never> }>('./pages/**/*.tsx');

void createInertiaApp({
    title: (title) => title ? `${title} | Namariq SupplyDesk` : 'Namariq SupplyDesk',
    resolve: (name) => {
        const page = pages[`./pages/${name}.tsx`];
        if (!page) throw new Error(`Unknown SupplyDesk page: ${name}`);
        return page();
    },
    setup: ({ el, App, props }) => createRoot(el).render(<App {...props} />),
    progress: { color: '#005092', showSpinner: false },
});
