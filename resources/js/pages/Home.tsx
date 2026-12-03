import { faGraduationCap, faLaptop, faThumbsUp, faUsers } from '@fortawesome/free-solid-svg-icons';

import largeBuilding from '../../images/building-1200.webp';
import smallBuilding from '../../images/building-640.webp';
import people from '../../images/people.svg';
import largeStudents from '../../images/students-1200.webp';
import smallStudents from '../../images/students-640.webp';
import { Icon, type IconDefinition } from '../components/Icon';
import { SiteLayout } from '../components/Layouts';
import { ArrowLink, Hero, Highlight, HighlightTitle, Invitation, Photo } from '../components/Showcase';
import type { HomeData } from '../types/pages';

const students = { large: largeStudents, small: smallStudents, width: 1200, height: 800 };
const building = { large: largeBuilding, small: smallBuilding, width: 1200, height: 800 };

const offers: { icon: IconDefinition; color: string; title: string; text: string }[] = [
    {
        icon: faThumbsUp,
        color: 'text-mathematics',
        title: 'Acessível e Gratuito',
        text: 'Aqui você encontra mentorias totalmente gratuitas e abertas para qualquer estudante do Brasil.',
    },
    {
        icon: faLaptop,
        color: 'text-computing',
        title: 'Tutorias ao vivo',
        text: 'Marque um horário com um de nossos alunos para tirar suas dúvidas em uma tutoria online.',
    },
    {
        icon: faGraduationCap,
        color: 'text-physics',
        title: 'Expandindo os horizontes',
        text: 'Descubra o mundo que a matemática pode oferecer conversando com alunos do IMPA Tech.',
    },
];

export default function Home({ studentCount }: HomeData) {
    return (
        <SiteLayout title="Aulas gratuitas com alunos do IMPA Tech">
            <Hero photo={students} alt="Dois alunos do IMPA Tech conversam e sorriem enquanto estudam com um tablet.">
                <h1 className="max-w-2xl text-3xl font-bold sm:text-4xl">
                    <Highlight color="mathematics">Conectando</Highlight> alunos por meio do Conhecimento e Tecnologia
                </h1>
                <p className="max-w-3xl text-lg font-bold sm:text-xl lg:text-2xl">
                    Um projeto de extensão do IMPA Tech, gratuito e 100% feito por alunos do Bacharelado em Matemática
                    da Tecnologia e Inovação para estudantes do ensino médio e da graduação de todo o Brasil. Aqui você
                    aprende, tira dúvidas e troca experiências com outros estudantes.
                </p>
                <p className="rounded-full bg-physics px-4 py-2 text-xl font-bold lg:text-2xl">
                    <Icon icon={faUsers} /> {studentCount.toLocaleString('pt-BR')}{' '}
                    {studentCount === 1 ? 'aluno cadastrado' : 'alunos cadastrados'}
                </p>
                <ArrowLink href="#sobre" color="computing">
                    Saiba Mais
                </ArrowLink>
            </Hero>

            <section
                id="sobre"
                className="mx-auto grid max-w-6xl scroll-mt-20 items-center gap-8 px-4 py-12 md:grid-cols-2"
            >
                <div>
                    <p className="mb-6 text-lg lg:text-2xl">
                        O IMPA Tech é uma instituição de ensino superior que oferece o curso de graduação em Bacharelado
                        em Matemática da Tecnologia e Inovação, financiada pelo Governo Federal, por meio do Ministério
                        da Ciência, Tecnologia e Inovação (MCTI) e do Ministério da Educação (MEC), com apoio da
                        Prefeitura Municipal do Rio de Janeiro. O curso tem como objetivo capacitar estudantes para
                        atuar no mercado de tecnologia e inovação, unindo o reconhecido rigor acadêmico do IMPA à
                        proximidade com empresas do hub de inovação do Rio de Janeiro, o Porto Maravalley.
                    </p>
                    <ArrowLink href="https://impatech.edu.br/" color="physics">
                        Conheça o IMPA Tech
                    </ArrowLink>
                </div>
                <Photo
                    photo={building}
                    alt="A fachada do IMPA Tech, com árvores e uma placa azul."
                    sizes="(min-width: 768px) 50vw, 100vw"
                    className="max-h-150 w-full object-[70%] md:h-full"
                />
            </section>

            <section className="mx-auto w-full max-w-6xl px-4 py-8">
                <HighlightTitle color="computing">Sobre o projeto Integrando</HighlightTitle>
                <div className="grid items-center gap-8 md:grid-cols-2">
                    <img
                        src={people}
                        width={600}
                        height={194}
                        loading="lazy"
                        alt="Desenho de um aluno no computador ligado a um tutor diante de um quadro."
                        className="w-full"
                    />
                    <p className="text-lg lg:text-2xl">
                        Nosso projeto é <strong>100% ministrado por alunos</strong> sob orientação de nossos docentes.
                        Oferecemos um ambiente de aprendizado colaborativo onde todos podem crescer juntos. Acreditamos
                        no poder da educação pessoa-para-pessoa, onde estudantes ajudam outros estudantes.
                    </p>
                </div>
            </section>

            <section className="mx-auto w-full max-w-6xl px-4 py-12 text-center">
                <h2 className="mb-10 inline-block border-b-4 border-physics text-3xl font-bold sm:text-4xl lg:text-5xl">
                    Como Podemos Ajudar
                </h2>
                <ul className="grid gap-6 md:grid-cols-3">
                    {offers.map((offer) => (
                        <li key={offer.title} className="rounded-3xl bg-white px-5 py-8 shadow-card">
                            <Icon icon={offer.icon} className={`text-4xl ${offer.color}`} />
                            <h3 className="mt-6 mb-3 font-bold lg:text-lg">{offer.title}</h3>
                            <p className="lg:text-xl">{offer.text}</p>
                        </li>
                    ))}
                </ul>
            </section>

            <Invitation
                title="Pronto para fazer parte desta comunidade?"
                text="Junte-se a nós e faça parte desta iniciativa de aprendizado colaborativo entre alunos."
                button="Agende sua tutoria!"
            />
        </SiteLayout>
    );
}
