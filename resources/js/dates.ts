import type { Day, Moment, Time, Weekday } from './types/pages';

/*
 * The site shows every date in the time of São Paulo, whatever the time zone of the browser is.
 */

const inSaoPaulo = (options: Intl.DateTimeFormatOptions) =>
    new Intl.DateTimeFormat('pt-BR', { ...options, timeZone: 'America/Sao_Paulo' });

const shortDate = inSaoPaulo({ day: '2-digit', month: '2-digit', year: 'numeric' });
const longDate = inSaoPaulo({ weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const time = inSaoPaulo({ hour: '2-digit', minute: '2-digit', hourCycle: 'h23' });
const month = inSaoPaulo({ month: 'long', year: 'numeric' });

// Noon in São Paulo is the same day in UTC, so adding days never crosses a limit.
const toDate = (when: Moment | Day) => new Date(when.includes('T') ? when : `${when}T12:00:00-03:00`);

/** 08/12/2026 */
export const formatDate = (when: Moment | Day) => shortDate.format(toDate(when));

/** terça-feira, 8 de dezembro de 2026 */
export const formatLongDate = (when: Moment | Day) => longDate.format(toDate(when));

/** dezembro de 2026 */
export const formatMonth = (day: Day) => month.format(toDate(day));

/** 14h30 */
export const formatTime = (when: Moment) => time.format(new Date(when)).replace(':', 'h');

/** 14h30 às 15h30 */
export const formatTimes = ({ startsAt, endsAt }: { startsAt: Moment; endsAt: Moment }) =>
    `${formatTime(startsAt)} às ${formatTime(endsAt)}`;

/** 08/12/2026, 14h30 às 15h30 */
export const formatDateAndTimes = (period: { startsAt: Moment; endsAt: Moment }) =>
    `${formatDate(period.startsAt)}, ${formatTimes(period)}`;

/** The server sends moments with the offset of São Paulo, so the text starts with the right day. */
export const dayOf = (moment: Moment) => moment.slice(0, 10) as Day;

export const today = () => toDay(new Date());

export function addDays(day: Day, days: number): Day {
    const date = toDate(day);
    date.setUTCDate(date.getUTCDate() + days);

    return toDay(date);
}

/** The first day of the month that is a number of months away. */
export function addMonths(day: Day, months: number): Day {
    const [year = 0, monthOfYear = 1] = day.split('-').map(Number);

    return new Date(Date.UTC(year, monthOfYear - 1 + months, 1)).toISOString().slice(0, 10) as Day;
}

/** Sunday is 0. */
export const weekdayIndex = (day: Day) => toDate(day).getUTCDay();

export const weekdayNames: Record<Weekday, string> = {
    monday: 'Segunda-feira',
    tuesday: 'Terça-feira',
    wednesday: 'Quarta-feira',
    thursday: 'Quinta-feira',
    friday: 'Sexta-feira',
    saturday: 'Sábado',
    sunday: 'Domingo',
};

type Wish = { weekday: Weekday | null; fromTime: Time | null; untilTime: Time | null };

/** Sábado, das 10h00 às 12h00 */
export function formatWish({ weekday, fromTime, untilTime }: Wish) {
    const from = fromTime?.replace(':', 'h');
    const until = untilTime?.replace(':', 'h');
    const hours =
        from && until ? `das ${from} às ${until}` : from ? `a partir das ${from}` : until ? `até as ${until}` : null;

    return [weekday ? weekdayNames[weekday] : 'Qualquer dia', hours ?? 'qualquer horário'].join(', ');
}

/** Whether a slot is inside the weekday and the hours that the student prefers. */
export function fitsWish(slot: { startsAt: Moment; endsAt: Moment }, { weekday, fromTime, untilTime }: Wish) {
    const weekdays = Object.keys(weekdayNames);
    const day = weekdays[(weekdayIndex(dayOf(slot.startsAt)) + 6) % 7];

    return (
        (!weekday || weekday === day) &&
        (!fromTime || slot.startsAt.slice(11, 16) >= fromTime) &&
        (!untilTime || (dayOf(slot.endsAt) === dayOf(slot.startsAt) && slot.endsAt.slice(11, 16) <= untilTime))
    );
}

const toDay = (date: Date) =>
    new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Sao_Paulo', dateStyle: 'short' }).format(date) as Day;
