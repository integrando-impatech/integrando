import { faFloppyDisk } from '@fortawesome/free-solid-svg-icons';
import { useForm } from '@inertiajs/react';

import { errorFor, goToFirstError } from '../forms';
import { routes } from '../routes';
import type { TeachingForm as Fields, TutorData } from '../types/pages';
import { Button } from './Button';
import { Checkbox, FieldGroup, TextField } from './Field';
import { Form } from './Form';

export function TeachingForm({ subjects, teaching }: Pick<TutorData, 'subjects' | 'teaching'>) {
    const form = useForm<Fields>({ topic_ids: teaching.topicIds, meet_link: teaching.meetLink ?? '' });

    const toggle = (topicId: number, checked: boolean) =>
        form.setData((data) => ({
            ...data,
            topic_ids: checked ? [...data.topic_ids, topicId] : data.topic_ids.filter((id) => id !== topicId),
        }));

    return (
        <Form onSubmit={() => form.put(routes.teaching, { preserveScroll: true, onError: goToFirstError })}>
            <FieldGroup label="Conteúdos que você pode ensinar" error={errorFor(form.errors, 'topic_ids')}>
                <div className="space-y-5">
                    {subjects.map((subject) => (
                        <fieldset
                            key={subject.id}
                            className="border-l-4 pl-4"
                            style={{ borderLeftColor: subject.color }}
                        >
                            <legend className="float-left mb-2 w-full text-lg font-semibold">{subject.name}</legend>
                            <div className="clear-left flex flex-wrap gap-x-6 gap-y-2">
                                {subject.topics.map((topic) => (
                                    <Checkbox
                                        key={topic.id}
                                        label={topic.name}
                                        checked={form.data.topic_ids.includes(topic.id)}
                                        onChange={(checked) => toggle(topic.id, checked)}
                                    />
                                ))}
                            </div>
                        </fieldset>
                    ))}
                </div>
            </FieldGroup>
            <TextField
                label="Link do Google Meet para suas aulas"
                type="url"
                value={form.data.meet_link}
                error={form.errors.meet_link}
                hint="O aluno recebe este link 15 minutos antes de cada aula."
                onChange={(link) => form.setData('meet_link', link)}
                placeholder="https://meet.google.com/abc-defg-hij"
                autoComplete="off"
            />
            <Button type="submit" icon={faFloppyDisk} loading={form.processing}>
                Salvar Matérias e Link
            </Button>
        </Form>
    );
}
