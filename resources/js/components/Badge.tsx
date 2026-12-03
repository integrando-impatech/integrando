import type { ReactNode } from 'react';

const looks = {
    neutral: 'bg-neutral-200 text-neutral-800',
    success: 'bg-[#d4edda] text-[#155724]',
    warning: 'bg-[#fff3cd] text-[#664d03]',
    danger: 'bg-[#f8d7da] text-[#721c24]',
    info: 'bg-[#cfeefb] text-[#0b4461]',
    highlight: 'bg-computing text-neutral-800',
};

export function Badge({ look = 'neutral', children }: { look?: keyof typeof looks; children: ReactNode }) {
    return (
        <span
            className={`inline-block rounded-full px-3 py-0.5 text-sm font-semibold whitespace-nowrap ${looks[look]}`}
        >
            {children}
        </span>
    );
}
