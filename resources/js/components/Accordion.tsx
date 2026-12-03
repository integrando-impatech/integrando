import { faChevronDown } from '@fortawesome/free-solid-svg-icons';
import type { ReactNode } from 'react';

import { Icon } from './Icon';

export function Accordion({ title, color, children }: { title: ReactNode; color?: string; children: ReactNode }) {
    return (
        <details className="group rounded-lg border border-neutral-300 bg-white" style={{ borderColor: color }}>
            <summary className="flex cursor-pointer items-center gap-3 px-4 py-3">
                <div className="min-w-0 flex-1">{title}</div>
                <Icon icon={faChevronDown} className="transition-transform group-open:rotate-180" />
            </summary>
            <div className="border-t border-neutral-200 px-4 py-3">{children}</div>
        </details>
    );
}
