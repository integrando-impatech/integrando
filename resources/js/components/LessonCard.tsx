import type { ReactNode } from 'react';

import type { SubjectName } from '../types/pages';
import { Icon, type IconDefinition } from './Icon';

/** A lesson, a lesson request or a slot, in the colour of its subject. */
export function LessonCard({
    subject,
    topic,
    badge,
    children,
    actions,
}: {
    subject: SubjectName;
    /** The text for an empty topic depends on the page. */
    topic: string;
    badge?: ReactNode;
    children: ReactNode;
    actions?: ReactNode;
}) {
    return (
        <li
            className="flex flex-col rounded-xl border-l-8 bg-white p-5 shadow-card"
            style={{ borderLeftColor: subject.color }}
        >
            <div className="mb-3 flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h3 className="text-lg font-semibold">{subject.name}</h3>
                    <p className="text-neutral-600">{topic}</p>
                </div>
                {badge}
            </div>
            <ul className="space-y-2">{children}</ul>
            {actions && <div className="mt-auto space-y-3 pt-4">{actions}</div>}
        </li>
    );
}

/** One line of a card. The label is for screen readers, because the icon says the same. */
export function Detail({ icon, label, children }: { icon: IconDefinition; label: string; children: ReactNode }) {
    return (
        <li className="flex gap-2">
            <Icon icon={icon} className="mt-1 w-5 shrink-0 text-secondary-dark" />
            <span className="sr-only">{label}:</span>
            <span className="min-w-0 break-words">{children}</span>
        </li>
    );
}

export const CardGrid = ({ children }: { children: ReactNode }) => (
    <ul className="grid gap-5 md:grid-cols-2 lg:grid-cols-3">{children}</ul>
);

export function EmptyState({ icon, title, children }: { icon: IconDefinition; title: string; children?: ReactNode }) {
    return (
        <div className="rounded-xl bg-neutral-50 px-4 py-10 text-center">
            <Icon icon={icon} className="mb-4 text-4xl text-secondary" />
            <p className="text-lg font-semibold">{title}</p>
            {children && <div className="mt-2 text-neutral-700">{children}</div>}
        </div>
    );
}
