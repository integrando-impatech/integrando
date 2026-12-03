import { faCalendarDay, faClock, faComment, faGraduationCap, faInbox, faUser } from '@fortawesome/free-solid-svg-icons';

import { AcceptRequest } from '../components/AcceptRequest';
import { SiteLayout } from '../components/Layouts';
import { CardGrid, Detail, EmptyState, LessonCard } from '../components/LessonCard';
import { PageBanner, Section } from '../components/Titles';
import { formatDate, formatWish } from '../dates';
import { formatEducation } from '../education';
import type { LessonRequestsData, PendingLessonRequest } from '../types/pages';

export default function LessonRequests({ requests, freeSlots }: LessonRequestsData) {
    const ordered = [
        ...requests.filter((request) => request.canAccept),
        ...requests.filter((request) => !request.canAccept),
    ];

    return (
        <SiteLayout title="Solicitações de Aulas">
            <PageBanner
                title="Solicitações de Aulas"
                lead={freeSlots ? 'Visualize e aceite solicitações de alunos' : 'Visualize as solicitações dos alunos'}
            />
            <Section title="Solicitações Pendentes">
                {ordered.length > 0 ? (
                    <CardGrid>
                        {ordered.map((request) => (
                            <Request key={request.id} request={request} freeSlots={freeSlots} />
                        ))}
                    </CardGrid>
                ) : (
                    <EmptyState icon={faInbox} title="Nenhuma solicitação pendente">
                        No momento não há alunos solicitando aulas.
                    </EmptyState>
                )}
            </Section>
        </SiteLayout>
    );
}

function Request({ request, freeSlots }: Pick<LessonRequestsData, 'freeSlots'> & { request: PendingLessonRequest }) {
    return (
        <LessonCard
            subject={request.subject}
            topic={request.topic ?? 'Qualquer conteúdo'}
            actions={
                freeSlots &&
                (request.canAccept ? (
                    <AcceptRequest request={request} slots={freeSlots} />
                ) : (
                    <p className="text-sm text-neutral-700">
                        Você não pode aceitar, porque não ensina{' '}
                        {request.topic ? 'este conteúdo' : 'nenhum conteúdo desta matéria'}.
                    </p>
                ))
            }
        >
            <Detail icon={faUser} label="Aluno">
                {request.student.name}
            </Detail>
            <Detail icon={faGraduationCap} label="Formação">
                {formatEducation(request.student)}
            </Detail>
            <Detail icon={faClock} label="Disponibilidade">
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
        </LessonCard>
    );
}
