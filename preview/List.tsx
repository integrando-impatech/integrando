import type { PreviewPage } from './page';

const addressOf = (page: PreviewPage, name: string) =>
    `${page.path}?${new URLSearchParams({ exemplo: name, ...(page.role && { quem: page.role }) }).toString()}`;

export const List = ({ pages }: { pages: PreviewPage[] }) => (
    <main className="mx-auto max-w-4xl px-4 py-10" lang="en">
        <title>Preview</title>
        <h1 className="mb-2 text-3xl font-bold">Pages of Integrando</h1>
        <p className="mb-8">
            Each link opens a page with invented data. The forms answer, and they save nothing. See also the{' '}
            <a href="/componentes" className="font-semibold underline">
                shared components
            </a>
            .
        </p>
        <ul className="space-y-4">
            {pages.map((page) => (
                <li key={page.title} className="rounded-xl bg-white p-5 shadow-card">
                    <h2 className="text-lg font-semibold">{page.title}</h2>
                    <p className="mb-3 text-sm text-neutral-600">
                        <code>{page.path}</code>, <code>resources/js/pages/{page.component}.tsx</code>
                    </p>
                    <ul className="flex flex-wrap gap-2">
                        {Object.keys(page.examples).map((name) => (
                            <li key={name}>
                                <a
                                    href={addressOf(page, name)}
                                    className="inline-block rounded-full bg-primary px-3 py-1 text-sm hover:bg-computing"
                                >
                                    {name}
                                </a>
                            </li>
                        ))}
                    </ul>
                </li>
            ))}
        </ul>
    </main>
);

/** The small bar over a page that changes the example. */
export const Switcher = ({ page, name }: { page: PreviewPage; name: string }) => (
    <nav
        aria-label="Preview"
        lang="en"
        className="fixed right-2 bottom-2 z-40 flex items-center gap-2 rounded-lg bg-black/80 px-3 py-2 text-sm text-white"
    >
        <a href="/" className="underline">
            All pages
        </a>
        <select
            aria-label="Example"
            value={name}
            onChange={(event) => location.assign(addressOf(page, event.target.value))}
            className="max-w-40 bg-transparent"
        >
            {Object.keys(page.examples).map((example) => (
                <option key={example} className="text-black">
                    {example}
                </option>
            ))}
        </select>
    </nav>
);
