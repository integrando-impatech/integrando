import { faFloppyDisk } from '@fortawesome/free-solid-svg-icons';
import { useForm } from '@inertiajs/react';

import { dayOf, formatDate, formatLongDate } from '../dates';
import { errorFor, goToFirstError } from '../forms';
import { routes } from '../routes';
import type { Day, OpenSlotsForm as Fields, Time, TutorData, TutorSlot } from '../types/pages';
import { Button } from './Button';
import { Calendar, type DayMark } from './Calendar';
import { Choice, FieldGroup } from './Field';
import { Form } from './Form';

const timeOf = (slot: TutorSlot) => slot.startsAt.slice(11, 16) as Time;

/** A tutor picks a day and marks its availability slots. The save also removes the free slots without a mark. */
export function OpenSlotsForm({ slotWindow, slotTimes, slots }: Pick<TutorData, 'slotWindow' | 'slotTimes' | 'slots'>) {
    const form = useForm<Fields>({ day: '', times: [] });
    const { day, times } = form.data;
    const slotsOf = (date: Day) => slots.filter((slot) => dayOf(slot.startsAt) === date);
    const booked = day
        ? slotsOf(day)
              .filter((slot) => slot.booked)
              .map(timeOf)
        : [];

    const marks = new Map(
        slots.map((slot): [Day, DayMark] => {
            const date = dayOf(slot.startsAt);
            const { length } = slotsOf(date);

            return [
                date,
                { text: `${length} h`, description: length === 1 ? '1 horário seu' : `${length} horários seus` },
            ];
        }),
    );

    const choose = (date: Day) =>
        form.setData({
            day: date,
            times: slotsOf(date)
                .filter((slot) => !slot.booked)
                .map(timeOf)
                .filter((time) => slotTimes.some(({ startsAt }) => startsAt === time)),
        });

    return (
        <Form onSubmit={() => form.put(routes.openSlots, { preserveScroll: true, onError: goToFirstError })}>
            <p>
                Escolha uma data entre {formatDate(slotWindow.from)} e {formatDate(slotWindow.until)} e marque os
                horários em que você está disponível.
            </p>
            <Calendar
                label="Datas para abrir horários"
                startAt={slotWindow.from}
                marks={marks}
                legend={{ marked: 'Dias com horários seus', blocked: 'Fora do período para abrir horários' }}
                chosen={day}
                canChoose={(date) => date >= slotWindow.from && date <= slotWindow.until}
                onChoose={choose}
            />
            {day && (
                <>
                    <FieldGroup
                        label={`Horários de ${formatLongDate(day)}`}
                        error={form.errors.day ?? errorFor(form.errors, 'times')}
                    >
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            {slotTimes.map(({ startsAt, endsAt }) => {
                                const isBooked = booked.includes(startsAt);
                                const label = `${startsAt} às ${endsAt}`.replaceAll(':', 'h');

                                return (
                                    <Choice
                                        key={startsAt}
                                        type="checkbox"
                                        name="times"
                                        label={isBooked ? `${label}, com aula marcada` : label}
                                        checked={isBooked || times.includes(startsAt)}
                                        disabled={isBooked}
                                        onChange={(checked) =>
                                            form.setData(
                                                'times',
                                                checked
                                                    ? [...times, startsAt]
                                                    : times.filter((time) => time !== startsAt),
                                            )
                                        }
                                    />
                                );
                            })}
                        </div>
                    </FieldGroup>
                    <Button type="submit" icon={faFloppyDisk} loading={form.processing}>
                        Salvar Horários
                    </Button>
                </>
            )}
        </Form>
    );
}
