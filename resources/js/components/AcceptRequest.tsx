import { faCheck } from '@fortawesome/free-solid-svg-icons';
import { useForm } from '@inertiajs/react';
import { useState } from 'react';

import { fitsWish, formatDateAndTimes, formatWish } from '../dates';
import { goToFirstError } from '../forms';
import { routes } from '../routes';
import type { AcceptLessonRequestForm, LessonRequestsData, PendingLessonRequest } from '../types/pages';
import { Button } from './Button';
import { Choice, FieldGroup } from './Field';
import { Form } from './Form';
import { Modal } from './Modal';

type Slots = NonNullable<LessonRequestsData['freeSlots']>;

/** A tutor chooses one of their free slots for a lesson request. */
export function AcceptRequest({ request, slots }: { request: PendingLessonRequest; slots: Slots }) {
    const [open, setOpen] = useState(false);
    const form = useForm<AcceptLessonRequestForm>({ availability_slot_id: null });

    if (slots.length === 0) {
        return (
            <>
                <p className="text-sm">Você precisa de um horário livre, a partir de amanhã, para aceitar.</p>
                <Button href={`${routes.tutor}#horarios`} look="secondary" small>
                    Abrir um horário
                </Button>
            </>
        );
    }

    const accept = () =>
        form.post(routes.acceptLessonRequest(request.id), {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
            onError: goToFirstError,
        });

    const choicesOf = (group: Slots) => (
        <div className="space-y-2">
            {group.map((slot) => (
                <Choice
                    key={slot.id}
                    type="radio"
                    name="availability_slot_id"
                    label={formatDateAndTimes(slot)}
                    checked={form.data.availability_slot_id === slot.id}
                    onChange={() => form.setData('availability_slot_id', slot.id)}
                />
            ))}
        </div>
    );
    const fitting = slots.filter((slot) => fitsWish(slot, request));
    const others = slots.filter((slot) => !fitsWish(slot, request));

    return (
        <>
            <Button look="success" small icon={faCheck} onClick={() => setOpen(true)}>
                Aceitar
            </Button>
            {open && (
                <Modal title={`Aceitar a solicitação de ${request.student.name}`} onClose={() => setOpen(false)}>
                    <Form onSubmit={accept}>
                        <p>
                            O aluno prefere: <strong>{formatWish(request)}</strong>.
                        </p>
                        <FieldGroup
                            label="Escolha um dos seus horários livres"
                            error={form.errors.availability_slot_id}
                        >
                            <div className="max-h-72 space-y-4 overflow-y-auto p-1">
                                {fitting.length > 0 && (
                                    <div>
                                        <p className="mb-2 text-sm font-semibold text-green-800">
                                            Combinam com a solicitação
                                        </p>
                                        {choicesOf(fitting)}
                                    </div>
                                )}
                                {others.length > 0 && (
                                    <div>
                                        <p className="mb-2 text-sm font-semibold">Fora do que o aluno prefere</p>
                                        {choicesOf(others)}
                                    </div>
                                )}
                            </div>
                        </FieldGroup>
                        <p className="text-sm">
                            A aula fica marcada, e vocês dois recebem um e-mail. O contato do aluno aparece na sua lista
                            de aulas.
                        </p>
                        <div className="flex flex-wrap justify-end gap-3">
                            <Button look="quiet" small onClick={() => setOpen(false)}>
                                Voltar
                            </Button>
                            <Button type="submit" look="success" small loading={form.processing}>
                                Marcar a aula
                            </Button>
                        </div>
                    </Form>
                </Modal>
            )}
        </>
    );
}
