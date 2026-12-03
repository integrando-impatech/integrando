import { faCalendarDay, faClock, faComment } from '@fortawesome/free-solid-svg-icons';

import { formatDate, formatWish } from '../dates';
import type { StudentLessonRequest } from '../types/pages';
import { Detail } from './LessonCard';

type Props = { request: Pick<StudentLessonRequest, 'weekday' | 'fromTime' | 'untilTime' | 'note' | 'createdAt'> };

export const LessonRequestDetails = ({ request }: Props) => (
    <>
        <Detail icon={faClock} label="Preferência">
            {formatWish(request)}
        </Detail>
        <Detail icon={faCalendarDay} label="Data da solicitação">
            Enviada em {formatDate(request.createdAt)}
        </Detail>
        {request.note && (
            <Detail icon={faComment} label="Observação">
                {request.note}
            </Detail>
        )}
    </>
);
