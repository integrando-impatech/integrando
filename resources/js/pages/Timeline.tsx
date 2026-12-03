import {
    faCalendarDays,
    faChalkboardUser,
    faCode,
    faRocket,
    faUsers,
    faUserTie,
} from '@fortawesome/free-solid-svg-icons';

import largePhoto from '../../images/timeline-1200.webp';
import smallPhoto from '../../images/timeline-640.webp';
import { Icon, type IconDefinition } from '../components/Icon';
import { SiteLayout } from '../components/Layouts';
import { ArrowLink, Hero, Highlight, HighlightTitle, Invitation } from '../components/Showcase';

const photo = { large: largePhoto, small: smallPhoto, width: 1200, height: 800 };

const events: { date: string; text: string; icon: IconDefinition; color: string }[] = [
    {
        date: 'Junho de 2025',
        text: 'Proposta inicial pelo professor Cláudio Lenz Cesar ao grupo dos supervisores de ênfases do IMPA Tech.',
        icon: faCalendarDays,
        color: 'bg-mathematics',
    },
    {
        date: 'Agosto de 2025',
        text: 'Primeiros passos da implementação da plataforma por Anderson Aquiles, logo após ouvir a ideia em sala de aula. Nessa etapa já foi criada uma plataforma funcional inicial.',
        icon: faCode,
        color: 'bg-computing',
    },
    {
        date: 'Agosto de 2025',
        text: 'Aquiles convidou Pedro Porto, Marcos Abílio e Yasmin Monteiro a se juntarem ao projeto. Juntos, os quatro melhoraram a plataforma já existente e colocaram no ar.',
        icon: faUsers,
        color: 'bg-data-science',
    },
    {
        date: '5 de Setembro de 2025',
        text: 'Numa reunião ficou acertado o início do teste piloto da plataforma com alunos das ONGs parceiras, marcando o início das atividades.',
        icon: faRocket,
        color: 'bg-mathematics',
    },
    {
        date: '18 de Setembro de 2025',
        text: 'Ocorreu a primeira aula oficial do projeto Integrando, marcando o início efetivo das atividades educacionais.',
        icon: faChalkboardUser,
        color: 'bg-physics',
    },
];

const people = [
    { name: 'Cláudio Lenz Cesar', role: 'Coordenador do Projeto' },
    { name: 'Anderson Aquiles', role: 'Aluno' },
    { name: 'Marcos Abílio', role: 'Aluno' },
    { name: 'Letícia Aleixo', role: 'Aluna' },
    { name: 'Pedro Porto', role: 'Aluno' },
    { name: 'Yasmin Monteiro', role: 'Aluna' },
];

export default function Timeline() {
    return (
        <SiteLayout title="Linha do Tempo">
            <Hero photo={photo} alt="Alunos do IMPA Tech estudam juntos com um tablet em uma sala de aula.">
                <h1 className="max-w-md text-3xl font-bold sm:text-4xl">
                    <Highlight color="mathematics">História</Highlight> do Projeto Integrando
                </h1>
                <p className="max-w-xl text-lg font-bold sm:text-xl lg:text-2xl">
                    Conheça a trajetória do nosso projeto, desde a concepção até a implementação, e todas as pessoas que
                    tornaram esta iniciativa possível.
                </p>
                <ArrowLink href="#historia" color="computing">
                    Ver História
                </ArrowLink>
            </Hero>

            <section id="historia" className="mx-auto w-full max-w-6xl scroll-mt-20 px-4 pt-12 pb-6">
                <HighlightTitle color="mathematics">Linha do Tempo do Projeto</HighlightTitle>
                <ol className="space-y-6">
                    {events.map((event) => (
                        <li key={event.text} className="flex gap-4 rounded-3xl bg-neutral-100 p-6">
                            <span
                                className={`inline-flex size-10 shrink-0 items-center justify-center rounded-full ${event.color}`}
                            >
                                <Icon icon={event.icon} />
                            </span>
                            <div>
                                <h3 className="text-lg font-semibold lg:text-xl">{event.date}</h3>
                                <p className="text-lg lg:text-2xl">{event.text}</p>
                            </div>
                        </li>
                    ))}
                </ol>
            </section>

            <section className="mx-auto w-full max-w-6xl px-4 py-6">
                <HighlightTitle color="computing">Principais Envolvidos</HighlightTitle>
                <ul className="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                    {people.map((person) => (
                        <li key={person.name} className="rounded-3xl bg-white px-3 py-8 text-center shadow-card">
                            <Icon icon={faUserTie} className="mb-5 text-4xl text-computing-dark" />
                            <h3 className="font-bold lg:text-lg">{person.name}</h3>
                            <p className="text-neutral-600 lg:text-xl">{person.role}</p>
                        </li>
                    ))}
                </ul>
            </section>

            <Invitation
                title="Faça parte desta história!"
                text="Junte-se a nós e contribua para esta iniciativa de aprendizado colaborativo entre alunos."
                button="Junte-se a Nós"
            />
        </SiteLayout>
    );
}
