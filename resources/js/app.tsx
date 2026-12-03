import '../css/app.css';

import { createInertiaApp, type ResolvedComponent } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

const pages = import.meta.glob<{ default: ResolvedComponent }>('./pages/**/*.tsx');

void createInertiaApp({
    title: (title) => (title ? `${title} | Integrando` : 'Integrando'),
    resolve: (name) => {
        const page = pages[`./pages/${name}.tsx`];

        if (!page) {
            throw new Error(`There is no page called ${name}.`);
        }

        return page().then((module) => module.default);
    },
    setup: ({ el, App, props }) => createRoot(el!).render(<App {...props} />),
    progress: { color: '#8a7f6a' },
});
