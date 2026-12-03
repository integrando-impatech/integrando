import './preview.css';

import { createInertiaApp, type ResolvedComponent } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

import type { FlashedData } from '../resources/js/types/pages';
import { adminPages } from './examples/admin';
import { studentPages } from './examples/student';
import { tutorPages } from './examples/tutor';
import { visitorPages } from './examples/visitor';
import { List, Switcher } from './List';
import type { PreviewPage } from './page';
import { Parts } from './Parts';

/*
 * Shows the pages without a server. The example data comes from preview/examples, and the part
 * below answers the links and the forms in place of Laravel.
 */

const pages = [...visitorPages, ...studentPages, ...tutorPages, ...adminPages];
const files = import.meta.glob<{ default: ResolvedComponent }>('../resources/js/pages/**/*.tsx');
const firstNames = { student: 'Ana', tutor: 'Carla', admin: 'Elisa' };

const params = new URLSearchParams(location.search);
const role = params.get('quem');
const matches = pages.filter(({ path }) => path === location.pathname);
// The first address lists the pages, so the home page needs the name of an example.
const isList = location.pathname === '/' && !params.has('exemplo');
const page = isList ? undefined : (matches.find((match) => match.role === role) ?? matches[0]);

/** What Laravel would send for an address of this page. */
function answer(current: PreviewPage, example: string, url: URL, errors = {}, message?: FlashedData['message']) {
    const { data } = current.examples[example]!;

    return {
        component: current.component,
        props: {
            auth: { user: current.role && { firstName: firstNames[current.role], role: current.role } },
            errors,
            ...(typeof data === 'function' ? data(url.searchParams) : data),
        },
        url: url.pathname + url.search + url.hash,
        version: null,
        flash: message ? { message } : {},
        rescuedProps: [],
        rememberedState: {},
    };
}

async function pressButtons(names: string[]) {
    for (const name of names) {
        await new Promise((resolve) => setTimeout(resolve, 300));
        [...document.querySelectorAll<HTMLElement>('button, label')]
            .find(({ ariaLabel, textContent }) => (ariaLabel ?? textContent.trim()) === name)
            ?.click();
    }
}

if (page) {
    const asked = params.get('exemplo') ?? '';
    const name = asked in page.examples ? asked : Object.keys(page.examples)[0]!;
    const { errors, message, press = [] } = page.examples[name]!;
    let currentUrl = new URL(location.href);

    void createInertiaApp({
        page: answer(page, name, currentUrl, {}, message),
        title: (title) => `${title} | Preview`,
        resolve: (component) => files[`../resources/js/pages/${component}.tsx`]!().then((file) => file.default),
        http: {
            async request({ url, method }) {
                // Long enough to see the state of a button while the request runs.
                await new Promise((resolve) => setTimeout(resolve, 400));

                const target = new URL(url, location.origin);

                if (method === 'get' && target.pathname !== page.path) {
                    target.searchParams.set('quem', page.role ?? '');
                    location.href = target.href;

                    return new Promise<never>(() => undefined);
                }

                if (method === 'get') {
                    target.searchParams.set('exemplo', name);
                    currentUrl = target;
                }

                const saved = { type: 'success', text: 'The preview answered, and it saved nothing.' } as const;

                return {
                    status: 200,
                    headers: { 'x-inertia': 'true', 'content-type': 'application/json' },
                    data: JSON.stringify(
                        answer(page, name, currentUrl, errors, method === 'get' || errors ? undefined : saved),
                    ),
                };
            },
        },
        setup({ el, App, props }) {
            createRoot(el!).render(
                <>
                    <App {...props} />
                    <Switcher page={page} name={name} />
                </>,
            );

            void pressButtons(press);
        },
    });
} else if (location.pathname === '/componentes') {
    const partsPage = {
        component: 'Parts',
        props: { auth: { user: null }, errors: {} },
        url: '/componentes',
        version: null,
        flash: {},
        rescuedProps: [],
        rememberedState: {},
    };

    void createInertiaApp({
        page: partsPage,
        title: () => 'Components | Preview',
        resolve: () => Parts,
        http: {
            async request() {
                await new Promise((resolve) => setTimeout(resolve, 400));

                return {
                    status: 200,
                    headers: { 'x-inertia': 'true', 'content-type': 'application/json' },
                    data: JSON.stringify(partsPage),
                };
            },
        },
        setup({ el, App, props }) {
            createRoot(el!).render(<App {...props} />);
        },
    });
} else {
    createRoot(document.getElementById('app')!).render(<List pages={pages} />);
}
