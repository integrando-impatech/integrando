import { faCheck, faChevronLeft, faChevronRight } from '@fortawesome/free-solid-svg-icons';
import { type KeyboardEvent, type ReactNode, useEffect, useRef, useState } from 'react';

import { addDays, addMonths, formatLongDate, formatMonth, today, weekdayIndex, weekdayNames } from '../dates';
import type { Day } from '../types/pages';
import { Icon } from './Icon';

export type DayMark = {
    /** A short text inside the day, such as the number of tutors. */
    text?: ReactNode;
    /** What a screen reader says about the day. */
    description: string;
};

type Props = {
    /** What the calendar shows, for screen readers. */
    label: string;
    marks: Map<Day, DayMark>;
    /** The meaning of a marked day and of a blocked day. */
    legend: { marked: string; blocked?: string };
    /** The calendar opens on the month of this day. */
    startAt?: Day;
    chosen?: Day | '';
    /** Without it, the calendar only shows the days. */
    onChoose?: (day: Day) => void;
    canChoose?: (day: Day) => boolean;
};

const weekdays = Object.values(weekdayNames);
const header = [weekdays[6]!, ...weekdays.slice(0, 6)];

const firstOfMonth = (day: Day) => addMonths(day, 0);

function weeksOf(month: Day): (Day | null)[][] {
    const next = addMonths(month, 1);
    const days: (Day | null)[] = Array.from({ length: weekdayIndex(month) }, () => null);

    for (let day = month; day < next; day = addDays(day, 1)) {
        days.push(day);
    }

    return Array.from({ length: Math.ceil(days.length / 7) }, (_, week) =>
        Array.from({ length: 7 }, (__, weekday) => days[week * 7 + weekday] ?? null),
    );
}

const steps: Record<string, (day: Day) => Day> = {
    ArrowLeft: (day) => addDays(day, -1),
    ArrowRight: (day) => addDays(day, 1),
    ArrowUp: (day) => addDays(day, -7),
    ArrowDown: (day) => addDays(day, 7),
    Home: (day) => addDays(day, -weekdayIndex(day)),
    End: (day) => addDays(day, 6 - weekdayIndex(day)),
    PageUp: (day) => addMonths(day, -1),
    PageDown: (day) => addMonths(day, 1),
};

export function Calendar({
    label,
    marks,
    legend,
    startAt,
    chosen,
    onChoose,
    canChoose = () => onChoose !== undefined,
}: Props) {
    const [month, setMonth] = useState(() => firstOfMonth(chosen || startAt || today()));
    const [active, setActive] = useState<Day | null>(null);
    const table = useRef<HTMLTableElement>(null);
    const moveFocus = useRef(false);
    const now = today();

    useEffect(() => {
        if (moveFocus.current) {
            moveFocus.current = false;
            table.current?.querySelector<HTMLElement>('button[tabindex="0"]')?.focus();
        }
    });

    const weeks = weeksOf(month);
    const days = weeks.flat().filter((day) => day !== null);

    // The Tab key stops at one day only. From there, the arrow keys move to the others.
    const stop = [active, chosen, days.find(canChoose), days[0]].find((day) => day && days.includes(day));

    function onKeyDown(event: KeyboardEvent, day: Day) {
        const step = steps[event.key];

        if (step) {
            event.preventDefault();
            moveFocus.current = true;
            setActive(step(day));
            setMonth(firstOfMonth(step(day)));
        }
    }

    function changeMonth(months: number) {
        setActive(null);
        setMonth(addMonths(month, months));
    }

    function renderDay(day: Day) {
        const mark = marks.get(day);
        const blocked = onChoose !== undefined && !canChoose(day);
        const isChosen = day === chosen;
        const look = isChosen
            ? 'border-secondary-darker bg-secondary-darker font-bold text-white'
            : mark
              ? 'border-green-700 bg-[#d4edda] font-bold text-[#155724]'
              : blocked
                ? 'border-transparent bg-neutral-100 text-neutral-500 line-through'
                : 'border-neutral-300 bg-white';
        const className = `flex h-13 w-full flex-col items-center justify-center rounded-md border text-sm leading-tight sm:h-14 sm:text-base ${day === now ? 'ring-2 ring-computing-dark ring-inset' : ''} ${look}`;
        const content = (
            <>
                <span aria-hidden>
                    {isChosen && <Icon icon={faCheck} className="mr-1 text-xs" />}
                    {Number(day.slice(8))}
                </span>
                {(mark?.text || day === now) && (
                    <span aria-hidden className="text-[0.65rem] font-medium no-underline sm:text-xs">
                        {mark?.text ?? 'hoje'}
                    </span>
                )}
            </>
        );
        const description = [
            formatLongDate(day),
            day === now && 'hoje',
            mark?.description,
            blocked && (legend.blocked ?? 'não pode ser escolhido'),
        ]
            .filter(Boolean)
            .join(', ');

        return onChoose ? (
            <button
                type="button"
                tabIndex={day === stop ? 0 : -1}
                aria-label={description}
                aria-pressed={isChosen}
                aria-disabled={blocked || undefined}
                onClick={() => {
                    if (!blocked) {
                        setActive(day);
                        onChoose(day);
                    }
                }}
                onKeyDown={(event) => onKeyDown(event, day)}
                className={`${className} ${blocked ? 'cursor-not-allowed' : 'cursor-pointer hover:border-secondary-darker hover:shadow-md'}`}
            >
                {content}
            </button>
        ) : (
            <div className={className}>
                {content}
                <span className="sr-only">{description}</span>
            </div>
        );
    }

    return (
        <div className="rounded-lg bg-white p-2 shadow-card sm:p-4">
            <div className="mb-3 flex items-center justify-between">
                <MonthButton label="Mês anterior" icon={faChevronLeft} onClick={() => changeMonth(-1)} />
                <p aria-live="polite" className="text-lg font-medium first-letter:uppercase sm:text-xl">
                    {formatMonth(month)}
                </p>
                <MonthButton label="Próximo mês" icon={faChevronRight} onClick={() => changeMonth(1)} />
            </div>
            <table ref={table} className="w-full table-fixed border-separate border-spacing-0.5 sm:border-spacing-1">
                <caption className="sr-only">
                    {label}, {formatMonth(month)}
                </caption>
                <thead>
                    <tr>
                        {header.map((name) => (
                            <th
                                key={name}
                                scope="col"
                                className="rounded-sm bg-neutral-200 py-1.5 text-xs font-semibold sm:text-sm"
                            >
                                <abbr title={name} className="no-underline">
                                    {name.slice(0, 3)}
                                </abbr>
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {weeks.map((week) => (
                        <tr key={week.find(Boolean)}>
                            {week.map((day, weekday) => (
                                <td key={header[weekday]} className="p-0">
                                    {day && renderDay(day)}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
            <ul className="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm">
                <LegendItem look="border-green-700 bg-[#d4edda]">{legend.marked}</LegendItem>
                {legend.blocked && (
                    <LegendItem look="border-transparent bg-neutral-200 line-through">{legend.blocked}</LegendItem>
                )}
            </ul>
        </div>
    );
}

function MonthButton({ label, icon, onClick }: { label: string; icon: typeof faCheck; onClick: () => void }) {
    return (
        <button
            type="button"
            aria-label={label}
            onClick={onClick}
            className="size-10 cursor-pointer rounded-md bg-primary hover:bg-secondary hover:text-white"
        >
            <Icon icon={icon} />
        </button>
    );
}

function LegendItem({ look, children }: { look: string; children: string }) {
    return (
        <li className="flex items-center gap-2">
            <span
                aria-hidden
                className={`inline-flex size-5 items-center justify-center rounded-sm border text-xs ${look}`}
            >
                1
            </span>
            {children}
        </li>
    );
}
