import { faCalendarCheck, faChalkboardUser, faUserGraduate, faUserTie } from '@fortawesome/free-solid-svg-icons';
import { router } from '@inertiajs/react';

import { NumberCard } from '../../components/Card';
import { SiteLayout } from '../../components/Layouts';
import { SubjectNumbersList } from '../../components/SubjectNumbersList';
import { PageBanner, Section } from '../../components/Titles';
import { TutorsCalendar } from '../../components/TutorsCalendar';
import { routes } from '../../routes';
import type { DashboardData } from '../../types/pages';

export default function Dashboard({ numbers, availableTutors, subjectNumbers }: DashboardData) {
    return (
        <SiteLayout title="Área do Administrador">
            <PageBanner title="Área do Administrador" lead="Visualize a disponibilidade e agendamentos dos tutores" />
            <div className="mx-auto grid w-full max-w-6xl grid-cols-2 gap-4 px-4 pt-10 lg:grid-cols-4">
                <NumberCard
                    number={numbers.upcomingLessons}
                    label="Aulas Agendadas"
                    hint="Aulas que ainda não terminaram"
                    icon={faCalendarCheck}
                />
                <NumberCard
                    number={numbers.availableTutors}
                    label="Tutores Disponíveis"
                    hint="Tutores com um horário livre no futuro"
                    icon={faChalkboardUser}
                />
                <NumberCard
                    number={numbers.tutors}
                    label="Tutores Cadastrados"
                    hint="Contas de tutores"
                    icon={faUserTie}
                />
                <NumberCard
                    number={numbers.students}
                    label="Alunos Cadastrados"
                    hint="Contas de alunos com e-mail confirmado"
                    icon={faUserGraduate}
                />
            </div>
            <Section title="Disponibilidade de Tutores">
                <p className="mb-4 text-center">Escolha um dia para ver as aulas dele.</p>
                <TutorsCalendar days={availableTutors} onChoose={(day) => router.visit(routes.lessonsOfDay(day))} />
            </Section>
            <Section title="Estatísticas por Matéria">
                <SubjectNumbersList subjects={subjectNumbers} />
            </Section>
        </SiteLayout>
    );
}
