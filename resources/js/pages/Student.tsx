import {
    faCalendarDay,
    faCalendarXmark,
    faChalkboardUser,
    faClock,
    faComment,
    faInbox,
    faPaperPlane,
    faVideo,
    faXmark,
} from '@fortawesome/free-solid-svg-icons';
import { useForm } from '@inertiajs/react';
import { useState } from 'react';

import { Alert } from '../components/Alert';
import { Badge } from '../components/Badge';
import { BookLesson } from '../components/BookLesson';
import { Button } from '../components/Button';
import { CancelLesson } from '../components/CancelLesson';
import { Card } from '../components/Card';
import { ConfirmButton } from '../components/ConfirmButton';
import { Icon } from '../components/Icon';
import { SiteLayout } from '../components/Layouts';
import { CardGrid, Detail, EmptyState, LessonCard } from '../components/LessonCard';
import { LessonRequestForm } from '../components/LessonRequestForm';
import { PageBanner, Section } from '../components/Titles';
import { formatDate, formatLongDate, formatTimes, formatWish } from '../dates';
import { routes } from '../routes';
import type {
    LessonRequestForm as RequestFields,
    LessonRequestStatus,
    StudentData,
    StudentLesson,
    StudentLessonRequest,
} from '../types/pages';

export default function Student({ subjects, chosenTopicId, times, lessons, lessonRequests, limits }: StudentData) {
    const requestForm = useForm<RequestFields>({
        subject_id: null,
        topic_id: null,
        weekday: '',
        from_time: '',
        until_time: '',
        note: '',
    });

    const [requesting, setRequesting] = useState(false);

    function startRequest(choice: Partial<RequestFields> = {}) {
        requestForm.setData((data) => ({ ...data, ...choice }));
        setRequesting(true);
        document.getElementById('solicitar')?.scrollIntoView({ behavior: 'smooth' });
    }

    return (
        <SiteLayout title="Área do Aluno">
            <PageBanner
                title="Área do Aluno"
                lead="Agende aulas com graduandos do IMPA Tech para receber suporte educacional"
            />

            <Section title="Agendar Aula">
                {lessons.length < limits.upcomingLessons ? (
                    <BookLesson
                        subjects={subjects}
                        chosenTopicId={chosenTopicId}
                        times={times}
                        onRequest={startRequest}
                    />
                ) : (
                    <Alert look="info">
                        Você já tem {limits.upcomingLessons} aulas marcadas, que é o limite. Depois de uma delas, ou se
                        você cancelar uma, pode marcar outra.
                    </Alert>
                )}
                <div id="solicitar" className="mt-6 scroll-mt-20">
                    <Card title="Quer ser avisado quando houver tutores?" icon={faPaperPlane}>
                        <p className="mb-5">
                            Diga o que quer estudar e quando pode. Se um tutor aceitar, a aula fica marcada e você
                            recebe um e-mail. Você pode ter até {limits.pendingRequests} solicitações pendentes por
                            matéria.
                        </p>
                        {requesting ? (
                            <LessonRequestForm
                                form={requestForm}
                                subjects={subjects}
                                onSent={() => setRequesting(false)}
                            />
                        ) : (
                            <Button look="secondary" icon={faPaperPlane} onClick={() => startRequest()}>
                                Solicitar uma aula
                            </Button>
                        )}
                    </Card>
                </div>
            </Section>

            <Section title="Minhas Solicitações">
                {lessonRequests.length > 0 ? (
                    <CardGrid>
                        {lessonRequests.map((request) => (
                            <LessonRequest key={request.id} request={request} />
                        ))}
                    </CardGrid>
                ) : (
                    <EmptyState icon={faInbox} title="Você ainda não enviou nenhuma solicitação" />
                )}
            </Section>

            <Section title="Seus Agendamentos">
                {lessons.length > 0 ? (
                    <CardGrid>
                        {lessons.map((lesson) => (
                            <Lesson key={lesson.id} lesson={lesson} />
                        ))}
                    </CardGrid>
                ) : (
                    <EmptyState icon={faCalendarXmark} title="Nenhum agendamento encontrado">
                        Você não possui aulas agendadas no momento.
                    </EmptyState>
                )}
            </Section>
        </SiteLayout>
    );
}

function Lesson({ lesson }: { lesson: StudentLesson }) {
    return (
        <LessonCard
            subject={lesson.subject}
            topic={lesson.topic ?? 'Conteúdo livre'}
            badge={<Badge look="success">Confirmada</Badge>}
            actions={
                <>
                    {lesson.meetLink ? (
                        <a
                            href={lesson.meetLink}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center gap-2 rounded-full bg-green-700 px-5 py-2.5 font-semibold text-white hover:bg-green-800"
                        >
                            <Icon icon={faVideo} /> Entrar no Google Meet
                        </a>
                    ) : (
                        <Alert look="info">
                            O link da aula aparece aqui 15 minutos antes do início. Se a página já estava aberta,
                            recarregue-a.
                        </Alert>
                    )}
                    <CancelLesson lesson={lesson} other="O tutor" action={routes.cancelLessonAsStudent(lesson.id)} />
                </>
            }
        >
            <Detail icon={faChalkboardUser} label="Tutor">
                Com {lesson.tutorName}
            </Detail>
            <Detail icon={faCalendarDay} label="Data">
                {formatLongDate(lesson.startsAt)}
            </Detail>
            <Detail icon={faClock} label="Horário">
                {formatTimes(lesson)}
            </Detail>
        </LessonCard>
    );
}

const statuses: Record<LessonRequestStatus, { look: 'warning' | 'success' | 'neutral'; text: string }> = {
    pending: { look: 'warning', text: 'Aguardando tutores' },
    accepted: { look: 'success', text: 'Atendida' },
    cancelled: { look: 'neutral', text: 'Cancelada' },
};

function LessonRequest({ request }: { request: StudentLessonRequest }) {
    const status = statuses[request.status];

    return (
        <LessonCard
            subject={request.subject}
            topic={request.topic ?? 'Qualquer conteúdo'}
            badge={<Badge look={status.look}>{status.text}</Badge>}
            actions={
                request.status === 'pending' && (
                    <ConfirmButton
                        label="Cancelar solicitação"
                        icon={faXmark}
                        title="Cancelar esta solicitação?"
                        confirm="Sim, cancelar"
                        action={routes.cancelLessonRequest(request.id)}
                    >
                        <p>Os tutores deixam de ver a solicitação. Você pode enviar outra depois.</p>
                    </ConfirmButton>
                )
            }
        >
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
