import { faPaperPlane } from '@fortawesome/free-solid-svg-icons';
import type { InertiaFormProps } from '@inertiajs/react';

import { weekdayNames } from '../dates';
import { goToFirstError } from '../forms';
import { routes } from '../routes';
import type { LessonRequestForm as Fields, Subject, Time, Weekday } from '../types/pages';
import { Button } from './Button';
import { Select, TextArea } from './Field';
import { Form } from './Form';

const hours = (from: number, until: number) =>
    Array.from({ length: until - from + 1 }, (_, index) => {
        const time = `${String(from + index).padStart(2, '0')}:00` as Time;

        return { value: time, label: time.replace(':', 'h') };
    });

const weekdays = (Object.keys(weekdayNames) as Weekday[]).map((value) => ({ value, label: weekdayNames[value] }));

/** Only the subject is required. */
export function LessonRequestForm({
    form,
    subjects,
    onSent,
}: {
    form: InertiaFormProps<Fields>;
    subjects: Subject[];
    onSent: () => void;
}) {
    const topics = subjects.find(({ id }) => id === form.data.subject_id)?.topics ?? [];

    function send() {
        form.post(routes.sendLessonRequest, {
            preserveScroll: true,
            onSuccess: (page) => {
                if (page.flash.message?.type === 'success') {
                    form.reset();
                    onSent();
                }
            },
            onError: goToFirstError,
        });
    }

    return (
        <Form onSubmit={send}>
            <div className="grid gap-5 sm:grid-cols-2">
                <Select
                    label="Matéria"
                    value={form.data.subject_id}
                    error={form.errors.subject_id}
                    onChange={(id) => form.setData((data) => ({ ...data, subject_id: id || null, topic_id: null }))}
                    options={subjects.map(({ id, name }) => ({ value: id, label: name }))}
                    empty="Selecione uma matéria"
                    required
                />
                <Select
                    label="Conteúdo específico"
                    value={form.data.topic_id}
                    error={form.errors.topic_id}
                    onChange={(id) => form.setData('topic_id', id || null)}
                    options={topics.map(({ id, name }) => ({ value: id, label: name }))}
                    empty="Qualquer conteúdo"
                    disabled={!form.data.subject_id}
                />
            </div>
            <div className="grid gap-5 sm:grid-cols-3">
                <Select
                    label="Dia da semana preferencial"
                    value={form.data.weekday}
                    error={form.errors.weekday}
                    onChange={(weekday) => form.setData('weekday', weekday)}
                    options={weekdays}
                    empty="Qualquer dia"
                />
                <Select
                    label="Horário início"
                    value={form.data.from_time}
                    error={form.errors.from_time}
                    onChange={(time) => form.setData('from_time', time)}
                    options={hours(7, 20)}
                    empty="Qualquer horário"
                />
                <Select
                    label="Horário fim"
                    value={form.data.until_time}
                    error={form.errors.until_time}
                    onChange={(time) => form.setData('until_time', time)}
                    options={hours(8, 23)}
                    empty="Qualquer horário"
                />
            </div>
            <TextArea
                label="Observação (opcional)"
                value={form.data.note}
                error={form.errors.note}
                hint="Os tutores veem este texto."
                onChange={(note) => form.setData('note', note)}
                maxLength={500}
            />
            <Button type="submit" icon={faPaperPlane} loading={form.processing}>
                Solicitar aula
            </Button>
        </Form>
    );
}
