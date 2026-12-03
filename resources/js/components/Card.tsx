import type { ReactNode } from 'react';

import { formatNumber } from '../numbers';
import { Icon, type IconDefinition } from './Icon';

export function Card({ title, icon, children }: { title?: string; icon?: IconDefinition; children: ReactNode }) {
    return (
        <div className="rounded-xl bg-white p-5 shadow-card sm:p-6">
            {title && (
                <h3 className="mb-4 text-xl font-semibold text-secondary-dark">
                    {icon && <Icon icon={icon} className="mr-2" />}
                    {title}
                </h3>
            )}
            {children}
        </div>
    );
}

export function NumberCard({
    number,
    label,
    hint,
    icon,
}: {
    number: number;
    label: string;
    hint?: string;
    icon?: IconDefinition;
}) {
    return (
        <div className="flex flex-col items-center rounded-xl bg-white p-5 text-center shadow-card">
            {icon && <Icon icon={icon} className="mb-3 text-4xl text-primary" />}
            <p className="order-1 font-medium text-secondary-dark">{label}</p>
            <p className="text-4xl font-bold text-secondary">{formatNumber(number)}</p>
            {hint && <p className="order-2 mt-1 text-sm text-neutral-600">{hint}</p>}
        </div>
    );
}
