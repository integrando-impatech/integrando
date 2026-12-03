import { faCalendarCheck, faHandPointDown } from '@fortawesome/free-solid-svg-icons';
import { router, useForm } from '@inertiajs/react';
import { type ReactNode, useState } from 'react';

import { dayOf, formatLongDate, formatTimes } from '../dates';
import { goToFirstError } from '../forms';
import { routes } from '../routes';
import type { BookLessonForm, Day, StudentData, Subject } from '../types/pages';
import { Alert } from './Alert';
import { Button } from './Button';
import { Calendar, type DayMark } from './Calendar';
import { Card } from './Card';
import { Choice, FieldGroup, Select, TextArea } from './Field';
import { Form } from './Form';

const subjectOfTopic = (subjects: Subject[], topicId: number | null) =>
    subjects.find((subject) => subject.topics.some((topic) => topic.id === topicId));

/** The steps to book a lesson. Each one appears after the one before it and can be changed later. */
export function BookLesson({
    subjects,
    chosenTopicId,
    times,
    onRequest,
}: Pick<StudentData, 'subjects' | 'chosenTopicId' | 'times'> & {
    /** The student prefers to send a lesson request about this subject. */
    onRequest: (choice: { subject_id: number; topic_id: number | null }) => void;
}) {
    const [subjectId, setSubjectId] = useState(() => subjectOfTopic(subjects, chosenTopicId)?.id ?? null);
    const [day, setDay] = useState<Day | ''>('');
    const [searching, setSearching] = useState(false);
    const form = useForm<BookLessonForm>({ topic_id: chosenTopicId, starts_at: '', note: '' });

    const subject = subjects.find(({ id }) => id === subjectId);
    const topic = subject?.topics.find(({ id }) => id === chosenTopicId);
    const days = new Map<Day, NonNullable<typeof times>>();

    for (const time of topic ? (times ?? []) : []) {
        days.set(dayOf(time.startsAt), [...(days.get(dayOf(time.startsAt)) ?? []), time]);
    }

    // After someone else took a time, the new list doesn't have it any more.
    const timesOfDay = day ? (days.get(day) ?? []) : [];
    const chosenTime = timesOfDay.find((time) => time.startsAt === form.data.starts_at);

    function chooseTopic(topicId: number | '') {
        setDay('');
        form.setData((data) => ({ ...data, topic_id: topicId || null, starts_at: '' }));
        router.get(
            topicId ? routes.studentWithTopic(topicId) : routes.student,
            {},
            {
                only: ['chosenTopicId', 'times'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onStart: () => setSearching(true),
                onFinish: () => setSearching(false),
            },
        );
    }

    function chooseSubject(id: number | '') {
        setSubjectId(id || null);

        if (chosenTopicId) {
            chooseTopic('');
        }
    }

    const book = () =>
        form.post(routes.bookLesson, {
            onSuccess: (page) => {
                if (page.flash.message?.type === 'success') {
                    form.setData({ topic_id: null, starts_at: '', note: '' });
                    setSubjectId(null);
                    setDay('');
                }
            },
            onError: goToFirstError,
        });

    return (
        <div className="space-y-6">
            <Card title="Escolha a matéria e o conteúdo">
                <div className="grid gap-5 sm:grid-cols-2">
                    <Select
                        label="Matéria que deseja estudar"
                        value={subjectId}
                        onChange={chooseSubject}
                        options={subjects.map(({ id, name }) => ({ value: id, label: name }))}
                        empty="Selecione uma matéria"
                    />
                    {subject && (
                        <Select
                            label="Conteúdo específico"
                            value={topic?.id ?? form.data.topic_id}
                            error={form.errors.topic_id}
                            onChange={chooseTopic}
                            options={subject.topics.map(({ id, name }) => ({ value: id, label: name }))}
                            empty="Selecione um conteúdo"
                            disabled={searching}
                        />
                    )}
                </div>
                {searching && <output className="mt-4 block">Procurando horários...</output>}
            </Card>

            {subject && topic && !searching && (
                <Card title="Escolha uma data">
                    {days.size > 0 ? (
                        <Calendar
                            label={`Datas com horários livres para ${topic.name}`}
                            startAt={[...days.keys()][0]}
                            marks={
                                new Map(
                                    [...days].map(([date, { length }]): [Day, DayMark] => [
                                        date,
                                        {
                                            text: `${length} h`,
                                            description: length === 1 ? '1 horário livre' : `${length} horários livres`,
                                        },
                                    ]),
                                )
                            }
                            legend={{ marked: 'Dias com horários livres', blocked: 'Sem horário livre' }}
                            chosen={day}
                            canChoose={(date) => days.has(date)}
                            onChoose={(date) => {
                                setDay(date);
                                form.setData('starts_at', '');
                            }}
                        />
                    ) : (
                        <Alert look="info">
                            Nenhum tutor tem um horário livre para este conteúdo agora. Envie uma solicitação, e você
                            recebe um e-mail quando um tutor aceitar.
                        </Alert>
                    )}
                    <RequestLink
                        onClick={() => onRequest({ subject_id: subject.id, topic_id: topic.id })}
                        text={days.size > 0 ? 'Nenhuma data serve para você?' : undefined}
                    />
                </Card>
            )}

            {topic && day && timesOfDay.length > 0 && (
                <Card title="Escolha o horário">
                    <p className="mb-4 first-letter:uppercase">
                        {formatLongDate(day)}, {topic.name}
                    </p>
                    <Form onSubmit={book}>
                        <FieldGroup label="Horários livres" error={form.errors.starts_at}>
                            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                {timesOfDay.map((time) => (
                                    <Choice
                                        key={time.startsAt}
                                        type="radio"
                                        name="starts_at"
                                        label={formatTimes(time)}
                                        checked={time === chosenTime}
                                        onChange={() => form.setData('starts_at', time.startsAt)}
                                    />
                                ))}
                            </div>
                        </FieldGroup>
                        {chosenTime && (
                            <>
                                <TextArea
                                    label="O que você deseja com essa aula?"
                                    value={form.data.note}
                                    error={form.errors.note}
                                    hint="O tutor recebe este texto."
                                    onChange={(note) => form.setData('note', note)}
                                    maxLength={500}
                                    placeholder="Descreva brevemente o que você gostaria de trabalhar com o tutor..."
                                    required
                                />
                                <Alert look="warning">
                                    <p>
                                        Ao confirmar o agendamento, você declara estar ciente de que a ausência em duas
                                        tutorias resultará em suspensão de 7 dias, podendo levar a banimento permanente
                                        em caso de reincidência.
                                    </p>
                                    <p className="mt-2">
                                        Atrasos iguais ou superiores a 15 minutos, contados a partir do início da aula,
                                        serão considerados como ausência do aluno, com a respectiva falta registrada.
                                    </p>
                                    <p className="mt-2">
                                        O link da aula aparece nesta página 15 minutos antes do início. O tutor poderá
                                        entrar em contato.
                                    </p>
                                </Alert>
                                <Button type="submit" icon={faCalendarCheck} loading={form.processing}>
                                    Confirmar Agendamento
                                </Button>
                            </>
                        )}
                    </Form>
                </Card>
            )}
        </div>
    );
}

function RequestLink({ onClick, text }: { onClick: () => void; text?: ReactNode }) {
    return (
        <div className="mt-5 flex flex-wrap items-center gap-3">
            {text}
            <Button look="secondary" small icon={faHandPointDown} onClick={onClick}>
                Enviar uma solicitação de aula
            </Button>
        </div>
    );
}
