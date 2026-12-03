import type { ReactNode } from 'react';

import smallBanner from '../../images/banner-640.webp';
import banner from '../../images/banner.webp';

/** The dark band at the top of the pages of students, tutors and admins. */
export function PageBanner({ title, lead, children }: { title: string; lead: string; children?: ReactNode }) {
    return (
        <div className="relative overflow-hidden bg-neutral-800 px-4 py-8 text-center text-white">
            <img
                src={banner}
                srcSet={`${smallBanner} 640w, ${banner} 1600w`}
                sizes="100vw"
                alt=""
                className="absolute inset-0 size-full object-cover opacity-10"
            />
            <div className="relative">
                <h1 className="inline-block rounded-full bg-computing px-5 py-1 text-3xl font-bold text-neutral-800 sm:text-4xl">
                    {title}
                </h1>
                <p className="mt-5 text-lg font-bold">{lead}</p>
                {children}
            </div>
        </div>
    );
}

export function SectionTitle({ children }: { children: string }) {
    return (
        <h2 className="mb-8 text-center text-3xl font-medium text-secondary after:mx-auto after:mt-2 after:block after:h-1 after:w-25 after:rounded-full after:bg-physics">
            {children}
        </h2>
    );
}

/** A part of a page with its title. */
export function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="mx-auto w-full max-w-6xl px-4 py-8">
            <SectionTitle>{title}</SectionTitle>
            {children}
        </section>
    );
}
