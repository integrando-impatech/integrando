import {
    faCalendarXmark,
    faChalkboardUser,
    faChevronLeft,
    faChevronRight,
    faClock,
    faUserGraduate,
} from '@fortawesome/free-solid-svg-icons';
import { router } from '@inertiajs/react';

import { Badge } from '../../components/Badge';
import { Button } from '../../components/Button';
import { Card } from '../../components/Card';
import { ConfirmButton } from '../../components/ConfirmButton';
import { ContactDetails } from '../../components/ContactDetails';
import { TextField } from '../../components/Field';
import { SiteLayout } from '../../components/Layouts';
import { CardGrid, Detail, EmptyState, LessonCard } from '../../components/LessonCard';
import { PageBanner, Section } from '../../components/Titles';
import { addDays, formatDate, formatDateAndTimes, formatTimes, today } from '../../dates';
import { formatEducation } from '../../education';
import { routes } from '../../routes';
import type { AdminLesson, Day, LessonsData } from '../../types/pages';

const open = (day: Day) => router.visit(routes.lessonsOfDay(day), { preserveScroll: true, preserveState: true });

export default function Lessons({ day, lessons }: LessonsData) {
    return (
        <SiteLayout title="Consulta de Aulas">
            <PageBanner title="Consulta de Aulas" lead="Consulte quais aulas estão agendadas por data" />
            <div className="mx-auto w-full max-w-6xl px-4 pt-10">
                <Card>
                    <div className="flex flex-wrap items-end gap-3">
                        <div className="w-full sm:w-64">
                            <TextField
                                label="Data"
                                type="date"
                                value={day}
                                onChange={(date) => date && open(date as Day)}
                            />
                        </div>
                        <Button look="quiet" small icon={faChevronLeft} onClick={() => open(addDays(day, -1))}>
                            Dia anterior
                        </Button>
                        <Button look="quiet" small onClick={() => open(today())}>
                            Hoje
                        </Button>
                        <Button look="quiet" small icon={faChevronRight} onClick={() => open(addDays(day, 1))}>
                            Próximo dia
                        </Button>
                    </div>
                </Card>
            </div>
            <Section title={`Aulas de ${formatDate(day)}`}>
                {lessons.length > 0 ? (
                    <CardGrid>
                        {lessons.map((lesson) => (
                            <Lesson key={lesson.id} lesson={lesson} />
                        ))}
                    </CardGrid>
                ) : (
                    <EmptyState icon={faCalendarXmark} title="Nenhuma aula nesta data" />
                )}
            </Section>
        </SiteLayout>
    );
}

function Lesson({ lesson }: { lesson: AdminLesson }) {
    const { student, tutor } = lesson;

    return (
        <LessonCard
            subject={lesson.subject}
            topic={lesson.topic ?? 'Conteúdo livre'}
            badge={
                lesson.cancelledAt ? <Badge look="danger">Cancelada</Badge> : <Badge look="success">Confirmada</Badge>
            }
            actions={
                !lesson.cancelledAt && (
                    <ConfirmButton
                        label="Cancelar aula"
                        icon={faCalendarXmark}
                        title="Cancelar esta aula?"
                        confirm="Sim, cancelar a aula"
                        action={routes.cancelLessonAsAdmin(lesson.id)}
                    >
                        <p>
                            A aula de {formatDateAndTimes(lesson)} deixa de existir. O tutor e o aluno recebem um e-mail
                            com o aviso.
                        </p>
                        <p>Depois do início da aula, o tutor perde as horas de extensão deste horário.</p>
                    </ConfirmButton>
                )
            }
        >
            <Detail icon={faClock} label="Horário">
                {formatTimes(lesson)}
            </Detail>
            <Detail icon={faChalkboardUser} label="Tutor">
                <strong>{tutor.name}</strong>
                <ContactDetails person={tutor} />
            </Detail>
            <Detail icon={faUserGraduate} label="Aluno">
                {student ? (
                    <>
                        <strong>{student.name}</strong>
                        <span className="block">{formatEducation(student)}</span>
                        <ContactDetails person={student} />
                    </>
                ) : (
                    'A conta do aluno foi removida.'
                )}
            </Detail>
        </LessonCard>
    );
}
