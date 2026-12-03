import type { ReactNode } from 'react';

/** A table that scrolls sideways inside its own box on a phone. */
export function Table({
    caption,
    headers,
    children,
}: {
    /** What the table shows, for screen readers. */
    caption: string;
    headers: string[];
    children: ReactNode;
}) {
    return (
        // A keyboard can only scroll a box that receives the focus.
        // oxlint-disable-next-line jsx-a11y/no-noninteractive-tabindex
        <section className="relative overflow-x-auto rounded-lg" aria-label={caption} tabIndex={0}>
            <table className="w-full border-collapse text-left">
                <caption className="sr-only">{caption}</caption>
                <thead className="bg-primary">
                    <tr>
                        {headers.map((header) => (
                            <th key={header} scope="col" className="px-2 py-2.5 font-semibold sm:px-3">
                                {header}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y divide-neutral-200">{children}</tbody>
            </table>
        </section>
    );
}

export const Cell = ({ nowrap, children }: { nowrap?: boolean; children?: ReactNode }) => (
    <td className={`px-2 py-2.5 align-top sm:px-3 ${nowrap ? 'whitespace-nowrap' : ''}`}>{children}</td>
);
