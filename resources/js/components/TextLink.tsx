import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

export const TextLink = ({ href, children }: { href: string; children: ReactNode }) => (
    <Link href={href} className="font-semibold text-secondary-dark underline">
        {children}
    </Link>
);
