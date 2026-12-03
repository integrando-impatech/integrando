import { faFloppyDisk } from '@fortawesome/free-solid-svg-icons';
import { useForm } from '@inertiajs/react';
import { useState } from 'react';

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
    // Only the marks that the tutor changed. The others follow the saved slots, which the rest of the page can change.
    const [changes, setChanges] = useState<Partial<Record<Time, boolean>>>({});
    const { day } = form.data;
    const slotsOf = (date: Day) => slots.filter((slot) => dayOf(slot.startsAt) === date);
    const slotsOfDay = day ? slotsOf(day) : [];
    const booked = slotsOfDay.filter((slot) => slot.booked).map(timeOf);
    const free = slotsOfDay.filter((slot) => !slot.booked).map(timeOf);
    const isMarked = (time: Time) => !booked.includes(time) && (changes[time] ?? free.includes(time));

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

    function choose(date: Day) {
        form.setData('day', date);
        setChanges({});
    }

    function save() {
        form.transform((data) => ({ ...data, times: slotTimes.map(({ startsAt }) => startsAt).filter(isMarked) }));
        form.put(routes.openSlots, {
            preserveScroll: true,
            onSuccess: (page) => {
                if (page.flash.message?.type === 'success') {
                    setChanges({});
                }
            },
            onError: goToFirstError,
        });
    }

    return (
        <Form onSubmit={save}>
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
                                        checked={isBooked || isMarked(startsAt)}
                                        disabled={isBooked}
                                        onChange={(marked) =>
                                            setChanges({
                                                ...changes,
                                                [startsAt]: marked === free.includes(startsAt) ? undefined : marked,
                                            })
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
