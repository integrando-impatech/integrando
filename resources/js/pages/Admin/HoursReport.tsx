import { faCalendarDays, faChartLine, faFilter } from '@fortawesome/free-solid-svg-icons';
import { useForm } from '@inertiajs/react';

import { Alert } from '../../components/Alert';
import { Button } from '../../components/Button';
import { Card, NumberCard } from '../../components/Card';
import { TextField } from '../../components/Field';
import { Form } from '../../components/Form';
import { SiteLayout } from '../../components/Layouts';
import { PdfButton } from '../../components/PdfButton';
import { Cell, Table } from '../../components/Table';
import { TextLink } from '../../components/TextLink';
import { PageBanner } from '../../components/Titles';
import { addDays, formatDate } from '../../dates';
import { goToFirstError } from '../../forms';
import { formatNumber } from '../../numbers';
import type { Report } from '../../pdf';
import { routes } from '../../routes';
import type { Day, HoursReportData, PeriodForm } from '../../types/pages';

const total = (tutors: HoursReportData['tutors'], key: 'lessons' | 'unusedSlots' | 'hours') =>
    tutors.reduce((sum, tutor) => sum + tutor[key], 0);

export default function HoursReport({ from, until, tutors }: HoursReportData) {
    const form = useForm<PeriodForm>({ inicio: from, fim: until });
    const period = `${formatDate(from)} a ${formatDate(addDays(until, -1))}`;

    const report = (): Report => ({
        fileName: `Relatorio_de_horas_${from}_a_${addDays(until, -1)}`,
        title: 'Relatório de horas de extensão',
        lines: [`Período: ${period}, com os dois dias incluídos`],
        tables: [
            {
                headers: ['Posição', 'Tutor', 'E-mail', 'Aulas dadas', 'Horários não utilizados', 'Horas'],
                rows: tutors.map((tutor, index) => [
                    `${index + 1}º`,
                    tutor.name,
                    tutor.email,
                    tutor.lessons,
                    tutor.unusedSlots,
                    formatNumber(tutor.hours),
                ]),
            },
        ],
    });

    return (
        <SiteLayout title="Horas de Extensão">
            <PageBanner title="Relatório de Horas" lead="Compare as horas de extensão dos tutores em um período" />
            <div className="mx-auto w-full max-w-6xl space-y-6 px-4 py-10">
                <div className="flex justify-end">
                    <PdfButton report={report} />
                </div>
                <Card title="Selecione o período" icon={faCalendarDays}>
                    <Form
                        onSubmit={() =>
                            form.get(routes.hoursReport, { preserveState: 'errors', onError: goToFirstError })
                        }
                    >
                        <div className="grid items-start gap-4 sm:grid-cols-2">
                            <TextField
                                label="Data inicial"
                                type="date"
                                value={form.data.inicio}
                                error={form.errors.inicio}
                                hint="Este dia conta."
                                onChange={(day) => form.setData('inicio', day as Day | '')}
                            />
                            <TextField
                                label="Data final"
                                type="date"
                                value={form.data.fim}
                                error={form.errors.fim}
                                hint="Este dia não conta. O período termina no fim do dia anterior."
                                onChange={(day) => form.setData('fim', day as Day | '')}
                            />
                        </div>
                        <Button type="submit" icon={faFilter} loading={form.processing}>
                            Filtrar
                        </Button>
                    </Form>
                </Card>
                <div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <NumberCard number={tutors.length} label="Tutores cadastrados" />
                    <NumberCard number={total(tutors, 'lessons')} label="Aulas dadas" />
                    <NumberCard number={total(tutors, 'unusedSlots')} label="Horários não utilizados" />
                    <NumberCard number={total(tutors, 'hours')} label="Horas de extensão" />
                </div>
                <Card title={`Horas dos tutores de ${period}`} icon={faChartLine}>
                    {tutors.length > 0 ? (
                        <Table
                            caption={`Horas de extensão de ${period}`}
                            headers={[
                                'Posição',
                                'Tutor',
                                'Horas',
                                'Aulas dadas',
                                'Horários não utilizados',
                                'E-mail',
                                'Detalhes',
                            ]}
                        >
                            {tutors.map((tutor, index) => (
                                <tr key={tutor.id}>
                                    <Cell>{index + 1}º</Cell>
                                    <Cell>{tutor.name}</Cell>
                                    <Cell>
                                        <strong>{formatNumber(tutor.hours)}</strong>
                                    </Cell>
                                    <Cell>{tutor.lessons}</Cell>
                                    <Cell>{tutor.unusedSlots}</Cell>
                                    <Cell>{tutor.email}</Cell>
                                    <Cell>
                                        <TextLink href={routes.tutorDetails(tutor.id)}>
                                            Detalhes<span className="sr-only"> de {tutor.name}</span>
                                        </TextLink>
                                    </Cell>
                                </tr>
                            ))}
                        </Table>
                    ) : (
                        <p>Nenhum tutor cadastrado.</p>
                    )}
                </Card>
                <Alert look="info">
                    <h2 className="mb-2 font-semibold">Como as horas são calculadas</h2>
                    <ul className="list-disc space-y-1 pl-5">
                        <li>Só contam os horários que já terminaram.</li>
                        <li>
                            Uma aula dada conta a duração do horário. Ela é de 1 hora hoje e era de 1 hora e meia nos
                            horários antigos.
                        </li>
                        <li>
                            Um horário não utilizado é um horário aberto sem aula. Ele conta 25% da duração em 2025 e
                            100% a partir de 2026.
                        </li>
                        <li>
                            Um horário não conta quando o tutor cancelou a última aula dele, ou quando alguém cancelou
                            essa aula depois do início.
                        </li>
                    </ul>
                </Alert>
            </div>
        </SiteLayout>
    );
}
