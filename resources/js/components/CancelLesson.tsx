import { faCalendarXmark } from '@fortawesome/free-solid-svg-icons';

import { formatDate, formatTimes } from '../dates';
import type { Moment } from '../types/pages';
import { ConfirmButton } from './ConfirmButton';
import { ContactAddress } from './ContactAddress';

/** The button that cancels a lesson, or the reason why the person can't cancel it. */
export function CancelLesson({
    lesson,
    other,
    action,
}: {
    lesson: { startsAt: Moment; endsAt: Moment; canCancel: boolean };
    /** Who receives the email about it. */
    other: string;
    action: string;
}) {
    return lesson.canCancel ? (
        <ConfirmButton
            label="Cancelar aula"
            icon={faCalendarXmark}
            title="Cancelar esta aula?"
            confirm="Sim, cancelar a aula"
            action={action}
        >
            <p>
                A aula de {formatDate(lesson.startsAt)}, {formatTimes(lesson)}, deixa de existir e o horário fica livre.
            </p>
            <p>{other} recebe um e-mail com o aviso.</p>
        </ConfirmButton>
    ) : (
        <p className="text-sm text-neutral-700">
            Não é mais possível cancelar pelo site, porque faltam menos de 24 horas para o início. Se precisar, escreva
            para <ContactAddress />.
        </p>
    );
}
