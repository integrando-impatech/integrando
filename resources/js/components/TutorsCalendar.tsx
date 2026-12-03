import type { Day, TutorsOnDay } from '../types/pages';
import { Calendar, type DayMark } from './Calendar';

/** The days on which tutors are available, with their number. */
export function TutorsCalendar({ days, onChoose }: { days: TutorsOnDay[]; onChoose?: (day: Day) => void }) {
    const marks = new Map(
        days.map(({ day, count }): [Day, DayMark] => {
            const word = count === 1 ? 'tutor' : 'tutores';
            // A day is too narrow for the word on a phone.
            const text = (
                <>
                    {count} <span className="max-sm:hidden">{word}</span>
                </>
            );

            return [day, { text, description: `${count} ${word} com horário livre` }];
        }),
    );

    return (
        <Calendar
            label="Dias com tutores disponíveis"
            startAt={days[0]?.day}
            marks={marks}
            legend={{ marked: 'Dias com tutores disponíveis, e quantos são' }}
            onChoose={onChoose}
        />
    );
}
