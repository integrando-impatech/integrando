import {
    faCalendarDay,
    faCalendarXmark,
    faClock,
    faComment,
    faEnvelope,
    faGraduationCap,
    faTrash,
    faUser,
} from '@fortawesome/free-solid-svg-icons';

import { Badge } from '../components/Badge';
import { CancelLesson } from '../components/CancelLesson';
import { Card } from '../components/Card';
import { ConfirmButton } from '../components/ConfirmButton';
import { ContactDetails } from '../components/ContactDetails';
import { Icon } from '../components/Icon';
import { SiteLayout } from '../components/Layouts';
import { CardGrid, Detail, EmptyState, LessonCard } from '../components/LessonCard';
import { OpenSlotsForm } from '../components/OpenSlotsForm';
import { SubjectNumbersList } from '../components/SubjectNumbersList';
import { TeachingForm } from '../components/TeachingForm';
import { PageBanner, Section } from '../components/Titles';
import { TutorsCalendar } from '../components/TutorsCalendar';
import { formatDate, formatDateAndTimes, formatLongDate, formatTimes } from '../dates';
import { formatEducation } from '../education';
import { formatHours } from '../numbers';
import { routes } from '../routes';
import type { TutorData, TutorLesson, TutorSlot } from '../types/pages';

export default function Tutor(props: TutorData) {
    const freeSlots = props.slots.filter((slot) => !slot.booked);

    return (
        <SiteLayout title="Área do Tutor">
            <PageBanner
                title="Área do Tutor"
                lead="Gerencie seus horários de atendimento e as matérias que você quer ensinar"
            >
                <p className="mt-6 inline-flex items-center gap-4 rounded-lg bg-white/90 px-5 py-3 text-neutral-800">
                    <Icon icon={faClock} className="text-2xl text-computing-dark" />
                    <span>
                        <strong className="block text-xl">{formatHours(props.hours.total)} de extensão</strong>
                        <span className="text-sm">até o fim de {formatDate(props.hours.until)}</span>
                    </span>
                </p>
            </PageBanner>

            <Section title="Escolha sua preferência de matérias">
                <Card>
                    <TeachingForm subjects={props.subjects} teaching={props.teaching} />
                </Card>
            </Section>

            <Section title="Disponibilidade de Outros Tutores">
                <TutorsCalendar days={props.otherTutors} />
            </Section>

            <div id="horarios" className="scroll-mt-16">
                <Section title="Seus Horários de Atendimento">
                    <Card>
                        <OpenSlotsForm
                            openingWindow={props.openingWindow}
                            slotTimes={props.slotTimes}
                            slots={props.slots}
                        />
                    </Card>
                </Section>
            </div>

            <Section title="Aulas Agendadas">
                {props.lessons.length > 0 ? (
                    <CardGrid>
                        {props.lessons.map((lesson) => (
                            <Lesson key={lesson.id} lesson={lesson} />
                        ))}
                    </CardGrid>
                ) : (
                    <EmptyState icon={faCalendarXmark} title="Você não tem aulas agendadas">
                        Abra horários e veja os pedidos de aulas para ajudar mais alunos.
                    </EmptyState>
                )}
            </Section>

            <Section title="Horários Disponíveis">
                {freeSlots.length > 0 ? (
                    <ul className="space-y-3">
                        {freeSlots.map((slot) => (
                            <FreeSlot key={slot.id} slot={slot} />
                        ))}
                    </ul>
                ) : (
                    <EmptyState icon={faClock} title="Você não tem horários livres" />
                )}
            </Section>

            <Section title="Estatísticas por Matéria">
                <SubjectNumbersList subjects={props.subjectNumbers} />
            </Section>
        </SiteLayout>
    );
}

function Lesson({ lesson }: { lesson: TutorLesson }) {
    const { student } = lesson;

    return (
        <LessonCard
            subject={lesson.subject}
            topic={lesson.topic ?? 'Conteúdo livre'}
            badge={<Badge look="success">Confirmada</Badge>}
            actions={<CancelLesson lesson={lesson} other="O aluno" action={routes.cancelLessonAsTutor(lesson.id)} />}
        >
            <Detail icon={faCalendarDay} label="Data">
                {formatLongDate(lesson.startsAt)}
            </Detail>
            <Detail icon={faClock} label="Horário">
                {formatTimes(lesson)}
            </Detail>
            <Detail icon={faUser} label="Aluno">
                {student.name}
            </Detail>
            <Detail icon={faGraduationCap} label="Formação">
                {formatEducation(student)}
            </Detail>
            <Detail icon={faEnvelope} label="Contato">
                <ContactDetails person={student} />
            </Detail>
            {lesson.note && (
                <Detail icon={faComment} label="O que o aluno deseja">
                    {lesson.note}
                </Detail>
            )}
        </LessonCard>
    );
}

const FreeSlot = ({ slot }: { slot: TutorSlot }) => (
    <li className="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white px-5 py-4 shadow-card">
        <p className="text-lg font-medium text-secondary-dark">{formatDateAndTimes(slot)}</p>
        <ConfirmButton
            label="Remover"
            icon={faTrash}
            title="Remover este horário?"
            confirm="Sim, remover"
            action={routes.removeSlot(slot.id)}
        >
            <p>Os alunos deixam de ver o horário de {formatDateAndTimes(slot)}.</p>
        </ConfirmButton>
    </li>
);
