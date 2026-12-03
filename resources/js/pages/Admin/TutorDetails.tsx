import {
    faArrowLeft,
    faBook,
    faCalendarDays,
    faClock,
    faUser,
    faUserGraduate,
} from '@fortawesome/free-solid-svg-icons';

import type { ReactNode } from 'react';

import { Badge } from '../../components/Badge';
import { Button } from '../../components/Button';
import { Card, NumberCard } from '../../components/Card';
import { ContactDetails } from '../../components/ContactDetails';
import { SiteLayout } from '../../components/Layouts';
import { PdfButton } from '../../components/PdfButton';
import { Cell, Table } from '../../components/Table';
import { PageBanner } from '../../components/Titles';
import { addDays, formatDate, formatTimes } from '../../dates';
import { formatEducation } from '../../education';
import { formatNumber } from '../../numbers';
import type { Report } from '../../pdf';
import { routes } from '../../routes';
import type { Period, SlotState, TutorDetailsData } from '../../types/pages';

const periods: Record<Period, string> = {
    '7': 'Últimos 7 dias',
    '30': 'Últimos 30 dias',
    '365': 'Últimos 365 dias',
    inicio: 'Desde o início',
};

const order: Period[] = ['7', '30', '365', 'inicio'];

const states: Record<SlotState, { look: 'success' | 'info' | 'danger'; text: string }> = {
    given: { look: 'success', text: 'Aula dada' },
    unused: { look: 'info', text: 'Não utilizado' },
    cancelled: { look: 'danger', text: 'Cancelado, não conta' },
};

const lessonState = (lesson: TutorDetailsData['lessons'][number]) => (lesson.cancelledAt ? 'Cancelada' : 'Dada');

const slotHeaders = ['Data', 'Horário', 'Estado', 'Horas'];
const lessonHeaders = ['Aluno', 'Matéria', 'Conteúdo', 'Data', 'Horário', 'Estado'];

export default function TutorDetails({ tutor, period, from, until, hours, slots, lessons }: TutorDetailsData) {
    const lastDay = formatDate(addDays(until, -1));
    const periodText = from ? `${formatDate(from)} a ${lastDay}` : `desde o início até ${lastDay}`;
    const studentOf = (lesson: (typeof lessons)[number]) => lesson.student ?? 'Conta removida';

    const report = (): Report => ({
        fileName: `Horas_do_tutor_${tutor.id}_ate_${addDays(until, -1)}`,
        title: 'Horas de extensão de um tutor',
        lines: [
            `Tutor: ${tutor.name}`,
            `E-mail: ${tutor.email}`,
            `Período: ${periodText}`,
            `Aulas dadas: ${hours.lessons}`,
            `Horários não utilizados: ${hours.unusedSlots}`,
            `Horas de extensão: ${formatNumber(hours.hours)}`,
        ],
        tables: [
            {
                title: 'Horários',
                headers: slotHeaders,
                rows: slots.map((slot) => [
                    formatDate(slot.startsAt),
                    formatTimes(slot),
                    states[slot.state].text,
                    formatNumber(slot.hours),
                ]),
            },
            {
                title: 'Aulas',
                headers: lessonHeaders,
                rows: lessons.map((lesson) => [
                    studentOf(lesson),
                    lesson.subject.name,
                    lesson.topic ?? 'Livre',
                    formatDate(lesson.startsAt),
                    formatTimes(lesson),
                    lessonState(lesson),
                ]),
            },
        ],
    });

    return (
        <SiteLayout title={tutor.name}>
            <PageBanner title="Informações do Tutor" lead="Visualize as horas do tutor no período selecionado" />
            <div className="mx-auto w-full max-w-6xl space-y-6 px-4 py-10">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 className="text-2xl font-semibold text-secondary-dark">{tutor.name}</h2>
                        <p>Período: {periodText}</p>
                    </div>
                    <div className="flex flex-wrap items-start gap-3">
                        <Button href={routes.hoursReport} look="quiet" small icon={faArrowLeft}>
                            Voltar ao relatório
                        </Button>
                        <PdfButton report={report} />
                    </div>
                </div>
                <Card title="Selecione o período" icon={faCalendarDays}>
                    <div className="flex flex-wrap gap-3">
                        {order.map((value) => (
                            <Button
                                key={value}
                                href={routes.tutorDetails(tutor.id, value)}
                                look={value === period ? 'primary' : 'quiet'}
                                small
                                current={value === period}
                            >
                                {periods[value]}
                            </Button>
                        ))}
                    </div>
                </Card>
                <div className="grid gap-4 sm:grid-cols-3">
                    <NumberCard number={hours.lessons} label="Aulas dadas" />
                    <NumberCard number={hours.unusedSlots} label="Horários não utilizados" />
                    <NumberCard number={hours.hours} label="Horas de extensão" />
                </div>
                <div className="grid items-start gap-6 lg:grid-cols-2">
                    <Card title="Informações pessoais" icon={faUser}>
                        <dl className="space-y-3">
                            <Information label="Contato">
                                <ContactDetails person={tutor} />
                            </Information>
                            <Information label="Lugar">
                                {tutor.city ? `${tutor.city}, ${tutor.state}` : 'Não informado'}
                            </Information>
                            <Information label="Formação">{formatEducation(tutor)}</Information>
                            <Information label="Link do Google Meet">
                                {tutor.meetLink ? (
                                    <a
                                        href={tutor.meetLink}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="break-all underline"
                                    >
                                        {tutor.meetLink}
                                    </a>
                                ) : (
                                    'Não informado'
                                )}
                            </Information>
                        </dl>
                    </Card>
                    <Card title="Matérias e conteúdos" icon={faBook}>
                        {tutor.teaching.length > 0 ? (
                            <ul className="space-y-4">
                                {tutor.teaching.map((subject) => (
                                    <li
                                        key={subject.name}
                                        className="border-l-4 pl-3"
                                        style={{ borderLeftColor: subject.color }}
                                    >
                                        <h3 className="font-semibold">{subject.name}</h3>
                                        <p>{subject.topics.join(', ')}</p>
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <p>O tutor ainda não escolheu nenhum conteúdo.</p>
                        )}
                    </Card>
                </div>
                <Card title="Horários do período" icon={faClock}>
                    {slots.length > 0 ? (
                        <Table caption="Horários do período" headers={slotHeaders}>
                            {slots.map((slot) => (
                                <tr key={slot.id}>
                                    <Cell>{formatDate(slot.startsAt)}</Cell>
                                    <Cell nowrap>{formatTimes(slot)}</Cell>
                                    <Cell>
                                        <Badge look={states[slot.state].look}>{states[slot.state].text}</Badge>
                                    </Cell>
                                    <Cell>{formatNumber(slot.hours)}</Cell>
                                </tr>
                            ))}
                        </Table>
                    ) : (
                        <p>Nenhum horário terminou neste período.</p>
                    )}
                </Card>
                <Card title="Aulas do período" icon={faUserGraduate}>
                    {lessons.length > 0 ? (
                        <Table caption="Aulas do período" headers={lessonHeaders}>
                            {lessons.map((lesson) => (
                                <tr key={lesson.id}>
                                    <Cell>{studentOf(lesson)}</Cell>
                                    <Cell>{lesson.subject.name}</Cell>
                                    <Cell>{lesson.topic ?? 'Livre'}</Cell>
                                    <Cell>{formatDate(lesson.startsAt)}</Cell>
                                    <Cell nowrap>{formatTimes(lesson)}</Cell>
                                    <Cell>
                                        <Badge look={lesson.cancelledAt ? 'danger' : 'success'}>
                                            {lessonState(lesson)}
                                        </Badge>
                                    </Cell>
                                </tr>
                            ))}
                        </Table>
                    ) : (
                        <p>Nenhuma aula neste período.</p>
                    )}
                </Card>
            </div>
        </SiteLayout>
    );
}

const Information = ({ label, children }: { label: string; children: ReactNode }) => (
    <div>
        <dt className="text-sm text-neutral-600">{label}</dt>
        <dd>{children}</dd>
    </div>
);
