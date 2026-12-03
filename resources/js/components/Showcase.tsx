import { faAngleRight } from '@fortawesome/free-solid-svg-icons';
import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { routes } from '../routes';
import { Icon } from './Icon';

/* The parts of the home page and the timeline. */

const colors = {
    mathematics: 'bg-mathematics',
    physics: 'bg-physics',
    'data-science': 'bg-data-science',
    computing: 'bg-computing',
};

type Color = keyof typeof colors;

type PhotoFile = { large: string; small: string; width: number; height: number };

export function Photo({
    photo,
    alt,
    sizes,
    eager,
    className,
}: {
    photo: PhotoFile;
    alt: string;
    sizes: string;
    /** For a photo on the first screen. The others load when the visitor gets near them. */
    eager?: boolean;
    className?: string;
}) {
    return (
        <img
            src={photo.large}
            srcSet={`${photo.small} 640w, ${photo.large} ${photo.width}w`}
            sizes={sizes}
            width={photo.width}
            height={photo.height}
            alt={alt}
            loading={eager ? 'eager' : 'lazy'}
            fetchPriority={eager ? 'high' : undefined}
            className={`rounded-3xl object-cover ${className}`}
        />
    );
}

/** A text on a band of colour. */
export const Highlight = ({ color, children }: { color: Color; children: ReactNode }) => (
    <span className={`rounded-full box-decoration-clone px-2 py-0.5 ${colors[color]}`}>{children}</span>
);

export const HighlightTitle = ({ color, children }: { color: Color; children: string }) => (
    <h2 className="mb-6 text-2xl font-bold lg:text-3xl">
        <Highlight color={color}>{children}</Highlight>
    </h2>
);

/** A link with a round arrow. It can also go to a part of the same page or to another site. */
export function ArrowLink({ href, color, children }: { href: string; color: Color; children: string }) {
    const className = 'group inline-flex items-center gap-1 text-xl font-bold sm:text-2xl lg:text-3xl';
    const content = (
        <>
            <span className={`rounded-full px-4 py-1.5 ${colors[color]}`}>{children}</span>
            <span
                className={`inline-flex size-10 shrink-0 items-center justify-center rounded-full text-base transition-transform group-hover:translate-x-1 ${colors[color]}`}
            >
                <Icon icon={faAngleRight} />
            </span>
        </>
    );

    return href.startsWith('/') ? (
        <Link href={href} className={className}>
            {content}
        </Link>
    ) : (
        <a href={href} className={className}>
            {content}
        </a>
    );
}

/** The first screen, with a photo beside a title. */
export function Hero({ photo, alt, children }: { photo: PhotoFile; alt: string; children: ReactNode }) {
    return (
        <div className="grid bg-white md:min-h-130 md:grid-cols-[1fr_2fr]">
            <Photo
                photo={photo}
                alt={alt}
                sizes="(min-width: 768px) 34vw, 100vw"
                eager
                className="h-60 w-full md:h-full md:max-h-150"
            />
            <div className="flex flex-col items-center justify-center gap-8 rounded-3xl bg-neutral-100 px-5 py-10 text-center">
                {children}
            </div>
        </div>
    );
}

/** The last part of the page. Someone who is logged in goes to their own area instead of the sign-up. */
export function Invitation({ title, text, button }: { title: string; text: string; button: string }) {
    const { user } = usePage().props.auth;

    return (
        <section className="mx-auto max-w-6xl px-4 py-16 text-center">
            <h2 className="mb-4 text-3xl font-bold sm:text-4xl lg:text-5xl">{title}</h2>
            <p className="mb-8 text-lg lg:text-2xl">{text}</p>
            <ArrowLink href={user ? routes[user.role] : routes.signUp} color="physics">
                {button}
            </ArrowLink>
        </section>
    );
}
