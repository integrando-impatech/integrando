import { faCalendarCheck, faInbox, faPlus, faTrash, faUsers } from '@fortawesome/free-solid-svg-icons';
import { type ReactNode, useState } from 'react';

import largeStudents from '../resources/images/students-1200.webp';
import smallStudents from '../resources/images/students-640.webp';
import { Accordion } from '../resources/js/components/Accordion';
import { Alert } from '../resources/js/components/Alert';
import { Badge } from '../resources/js/components/Badge';
import { Button } from '../resources/js/components/Button';
import { Calendar, type DayMark } from '../resources/js/components/Calendar';
import { CancelLesson } from '../resources/js/components/CancelLesson';
import { Card, NumberCard } from '../resources/js/components/Card';
import { ConfirmButton } from '../resources/js/components/ConfirmButton';
import { ContactDetails } from '../resources/js/components/ContactDetails';
import { EmailForm } from '../resources/js/components/EmailForm';
import { Checkbox, Choice, FieldGroup, Select, TextArea, TextField } from '../resources/js/components/Field';
import { CardGrid, Detail, EmptyState, LessonCard } from '../resources/js/components/LessonCard';
import { LessonRequestDetails } from '../resources/js/components/LessonRequestDetails';
import { Modal } from '../resources/js/components/Modal';
import { NewPasswordFields } from '../resources/js/components/NewPasswordFields';
import { PdfButton } from '../resources/js/components/PdfButton';
import { PersonFields, PlaceAndEducationFields } from '../resources/js/components/PersonalFields';
import { ArrowLink, Hero, Highlight, HighlightTitle, Invitation } from '../resources/js/components/Showcase';
import { SubjectNumbersList } from '../resources/js/components/SubjectNumbersList';
import { Cell, Table } from '../resources/js/components/Table';
import { TextLink } from '../resources/js/components/TextLink';
import { PageBanner, SectionTitle } from '../resources/js/components/Titles';
import { TutorsCalendar } from '../resources/js/components/TutorsCalendar';
import type { AccountFields, Day } from '../resources/js/types/pages';
import { ana, bruno, day, lessonTime, mathematics, moment, subjectNumbers } from './data';

const options = [
    { value: 'a', label: 'Logaritmos' },
    { value: 'b', label: 'Trigonometria' },
];

export function Parts() {
    const [text, setText] = useState('Ana Souza');
    const [note, setNote] = useState('Não entendo a mudança de base.');
    const [choice, setChoice] = useState<string>('a');
    const [checked, setChecked] = useState(true);
    const [modal, setModal] = useState(false);
    const [chosen, setChosen] = useState<Day | ''>(day(4));
    const [passwords, setPasswords] = useState({ password: '', password_confirmation: '' });
    const [person, setPerson] = useState<AccountFields>({
        name: ana.name,
        phone: '(21) 99999-0000',
        state: 'RJ',
        city: 'Rio de Janeiro',
        education_level: 'undergraduate',
        school_year: '2º',
        course: 'Matemática',
    });

    return (
        <>
            <title>Components | Preview</title>
            <PageBanner title="Componentes" lead="As partes de que todas as páginas são feitas" />
            <main className="mx-auto max-w-6xl space-y-12 px-4 py-10">
                <Part name="Button">
                    <div className="flex flex-wrap items-center gap-3">
                        <Button>Primary</Button>
                        <Button look="secondary">Secondary</Button>
                        <Button look="success" icon={faPlus}>
                            Success
                        </Button>
                        <Button look="danger">Danger</Button>
                        <Button look="quiet">Quiet</Button>
                        <Button small>Small</Button>
                        <Button disabled>Disabled</Button>
                        <Button loading>Loading</Button>
                    </div>
                </Part>

                <Part name="TextField, TextArea, Select and Checkbox">
                    <div className="grid gap-6 md:grid-cols-3">
                        <TextField label="Normal" value={text} onChange={setText} hint="Uma dica sobre o campo." />
                        <TextField label="Desabilitado" value={text} disabled />
                        <TextField label="Com erro" value={text} onChange={setText} error="Informe o nome completo." />
                        <TextField label="Senha" type="password" value={text} onChange={setText} />
                        <TextField label="Só leitura" value={text} readOnly />
                        <TextField label="Data" type="date" value={day(0)} onChange={() => undefined} />
                        <TextArea label="Texto longo" value={note} onChange={setNote} maxLength={500} />
                        <TextArea
                            label="Texto longo com erro"
                            value=""
                            onChange={() => undefined}
                            maxLength={500}
                            error="Escreva um recado."
                        />
                        <div />
                        <Select
                            label="Lista"
                            value={choice}
                            onChange={setChoice}
                            options={options}
                            empty="Selecione um conteúdo"
                        />
                        <Select
                            label="Lista desabilitada"
                            value=""
                            onChange={() => undefined}
                            options={options}
                            empty="Primeiro selecione a matéria"
                            disabled
                        />
                        <Select
                            label="Lista com erro"
                            value=""
                            onChange={() => undefined}
                            options={options}
                            empty="Selecione um conteúdo"
                            error="Escolha um conteúdo."
                        />
                        <Checkbox label="Normal" checked={checked} onChange={setChecked} />
                        <Checkbox label="Desabilitado" checked onChange={() => undefined} disabled />
                        <Checkbox
                            label="Com erro"
                            checked={false}
                            onChange={() => undefined}
                            error="Aceite os termos."
                        />
                        <FieldGroup label="Opções">
                            <div className="space-y-2">
                                <Choice
                                    type="checkbox"
                                    name="choice"
                                    label="10h00 às 11h00"
                                    checked={checked}
                                    onChange={setChecked}
                                />
                                <Choice
                                    type="checkbox"
                                    name="choice"
                                    label="14h30 às 15h30, com aula marcada"
                                    checked
                                    onChange={() => undefined}
                                    disabled
                                />
                            </div>
                        </FieldGroup>
                        <FieldGroup label="Opções com erro" error="Escolha um horário.">
                            <Choice
                                type="radio"
                                name="radio"
                                label="10h00 às 11h00"
                                checked={false}
                                onChange={() => undefined}
                            />
                        </FieldGroup>
                    </div>
                </Part>

                <Part name="Alert and Badge">
                    <div className="space-y-3">
                        <Alert look="success">Aula marcada!</Alert>
                        <Alert look="error">Este horário acabou de ser ocupado.</Alert>
                        <Alert look="warning">Não é possível desfazer esta ação.</Alert>
                        <Alert look="info" onClose={() => undefined}>
                            Uma mensagem que a pessoa pode fechar.
                        </Alert>
                        <div className="flex flex-wrap gap-2">
                            <Badge>Neutral</Badge>
                            <Badge look="success">Success</Badge>
                            <Badge look="warning">Warning</Badge>
                            <Badge look="danger">Danger</Badge>
                            <Badge look="info">Info</Badge>
                            <Badge look="highlight">Highlight</Badge>
                        </div>
                    </div>
                </Part>

                <Part name="Card, NumberCard, LessonCard, LessonRequestDetails and EmptyState">
                    <div className="space-y-6">
                        <div className="grid gap-5 md:grid-cols-2">
                            <Card title="Título do cartão" icon={faUsers}>
                                O conteúdo do cartão.
                            </Card>
                            <NumberCard
                                number={23}
                                label="Aulas Agendadas"
                                hint="Uma explicação"
                                icon={faCalendarCheck}
                            />
                        </div>
                        <CardGrid>
                            <LessonCard
                                subject={mathematics}
                                topic="Logaritmos"
                                badge={<Badge look="success">Confirmada</Badge>}
                                actions={
                                    <Button small look="danger">
                                        Cancelar aula
                                    </Button>
                                }
                            >
                                <Detail icon={faUsers} label="Tutor">
                                    Com Carla Dias
                                </Detail>
                            </LessonCard>
                            <LessonCard
                                subject={mathematics}
                                topic="Trigonometria"
                                badge={<Badge look="warning">Aguardando tutores</Badge>}
                            >
                                <LessonRequestDetails
                                    request={{
                                        weekday: 'saturday',
                                        fromTime: '10:00',
                                        untilTime: '12:00',
                                        note: 'Tenho uma prova no fim do mês.',
                                        createdAt: moment(-2, '18:40'),
                                    }}
                                />
                            </LessonCard>
                        </CardGrid>
                        <EmptyState icon={faInbox} title="Nenhuma solicitação pendente">
                            No momento não há alunos solicitando aulas.
                        </EmptyState>
                    </div>
                </Part>

                <Part name="Table">
                    <Table caption="Exemplo de tabela" headers={['Posição', 'Tutor', 'E-mail', 'Aulas dadas', 'Horas']}>
                        {['Carla Dias', 'Davi Melo'].map((name, index) => (
                            <tr key={name}>
                                <Cell>{index + 1}º</Cell>
                                <Cell>{name}</Cell>
                                <Cell>tutor.com.um.endereco.longo@example.com</Cell>
                                <Cell>{4 - index}</Cell>
                                <Cell>{7 - index}</Cell>
                            </tr>
                        ))}
                    </Table>
                </Part>

                <Part name="Accordion and Modal">
                    <div className="space-y-3">
                        <Accordion title="Matemática" color={mathematics.color}>
                            O conteúdo aparece quando a pessoa abre.
                        </Accordion>
                        <Button onClick={() => setModal(true)}>Abrir a janela</Button>
                        {modal && (
                            <Modal title="Cancelar esta aula?" onClose={() => setModal(false)}>
                                <p className="mb-5">O tutor recebe um e-mail com o aviso.</p>
                                <Button small look="danger" onClick={() => setModal(false)}>
                                    Sim, cancelar a aula
                                </Button>
                            </Modal>
                        )}
                    </div>
                </Part>

                <Part name="Calendar">
                    <div className="grid gap-8 lg:grid-cols-2">
                        <Use name="A student chooses a date with a free tutor">
                            <Calendar
                                label="Datas com horários livres"
                                marks={marks([2, 4, 9], 'livre')}
                                legend={{ marked: 'Dias com horários livres', blocked: 'Sem horário livre' }}
                                chosen={chosen}
                                canChoose={(date) => [2, 4, 9].map(day).includes(date)}
                                onChoose={setChosen}
                            />
                        </Use>
                        <Use name="A tutor chooses a date to open availability slots">
                            <Calendar
                                label="Datas para abrir horários"
                                marks={marks([4], 'seu')}
                                legend={{ marked: 'Dias com horários seus', blocked: 'Fora do período' }}
                                chosen={chosen}
                                canChoose={(date) => date >= day(3) && date <= day(21)}
                                onChoose={setChosen}
                            />
                        </Use>
                        <Use name="A tutor sees the days of other tutors">
                            <TutorsCalendar
                                days={[
                                    { day: day(2), count: 1 },
                                    { day: day(5), count: 12 },
                                ]}
                            />
                        </Use>
                        <Use name="An admin sees the days with available tutors and opens one">
                            <TutorsCalendar days={[{ day: day(3), count: 9 }]} onChoose={setChosen} />
                        </Use>
                    </div>
                </Part>

                <Part name="TextLink, ContactDetails, ConfirmButton, CancelLesson and PdfButton">
                    <div className="space-y-6">
                        <p>
                            Link no texto: <TextLink href="/componentes">Voltar ao início</TextLink>
                        </p>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Card title="Com telefone">
                                <ContactDetails person={ana} />
                            </Card>
                            <Card title="Sem telefone">
                                <ContactDetails person={bruno} />
                            </Card>
                        </div>
                        <div className="flex flex-wrap items-start gap-6">
                            <ConfirmButton
                                label="Remover horário"
                                icon={faTrash}
                                title="Remover este horário?"
                                confirm="Sim, remover"
                                action="/componentes"
                            >
                                <p>Os alunos deixam de ver este horário.</p>
                            </ConfirmButton>
                            <CancelLesson
                                lesson={{ ...lessonTime(4, '10:00', '11:00'), canCancel: true }}
                                other="O tutor"
                                action="/componentes"
                            />
                            <CancelLesson
                                lesson={{ ...lessonTime(0, '14:30', '15:30'), canCancel: false }}
                                other="O tutor"
                                action="/componentes"
                            />
                            <PdfButton
                                report={() => ({
                                    fileName: 'exemplo.pdf',
                                    title: 'Exemplo',
                                    lines: ['Pré-visualização'],
                                    tables: [{ headers: ['Tutor', 'Horas'], rows: [['Carla Dias', '10 h']] }],
                                })}
                            />
                        </div>
                    </div>
                </Part>

                <Part name="EmailForm, NewPasswordFields and PersonalFields">
                    <div className="grid gap-8 lg:grid-cols-2">
                        <Card title="EmailForm">
                            <EmailForm action="/componentes" button="Enviar link" />
                        </Card>
                        <Card title="NewPasswordFields">
                            <div className="space-y-4">
                                <NewPasswordFields
                                    values={passwords}
                                    errors={{ password: 'As senhas não são iguais.' }}
                                    onChange={(field, password) => setPasswords({ ...passwords, [field]: password })}
                                />
                            </div>
                        </Card>
                        <Card title="PersonalFields">
                            <div className="space-y-4">
                                <PersonFields
                                    values={person}
                                    errors={{}}
                                    onChange={(fields) => setPerson((data) => ({ ...data, ...fields }))}
                                />
                                <PlaceAndEducationFields
                                    values={person}
                                    errors={{}}
                                    onChange={(fields) => setPerson((data) => ({ ...data, ...fields }))}
                                    levels={['high_school', 'undergraduate', 'postgraduate']}
                                />
                            </div>
                        </Card>
                        <Card title="PersonalFields, when an admin can leave them empty">
                            <div className="space-y-4">
                                <PlaceAndEducationFields
                                    values={person}
                                    errors={{}}
                                    onChange={(fields) => setPerson((data) => ({ ...data, ...fields }))}
                                    levels={['high_school', 'undergraduate', 'postgraduate']}
                                    optional
                                />
                            </div>
                        </Card>
                    </div>
                </Part>

                <Part name="SubjectNumbersList">
                    <SubjectNumbersList subjects={subjectNumbers} />
                </Part>

                <Part name="Showcase">
                    <div className="space-y-6">
                        <Hero
                            photo={{ large: largeStudents, small: smallStudents, width: 1200, height: 800 }}
                            alt="Dois alunos do IMPA Tech conversam e sorriem enquanto estudam com um tablet."
                        >
                            <h3 className="text-3xl font-bold">Um título ao lado de uma foto</h3>
                        </Hero>
                        <HighlightTitle color="mathematics">Título com destaque</HighlightTitle>
                        <p className="text-xl font-bold">
                            Um texto com <Highlight color="computing">destaque</Highlight> colorido.
                        </p>
                        <ArrowLink href="/componentes" color="physics">
                            Ver mais
                        </ArrowLink>
                        <Invitation title="Faça parte!" text="Junte-se ao projeto Integrando." button="Começar agora" />
                    </div>
                </Part>
            </main>
        </>
    );
}

const marks = (days: number[], description: string) =>
    new Map(
        days.map((distance): [Day, DayMark] => [
            day(distance),
            { text: '2 h', description: `2 horários, ${description}` },
        ]),
    );

const Part = ({ name, children }: { name: string; children: ReactNode }) => (
    <section>
        <SectionTitle>{name}</SectionTitle>
        {children}
    </section>
);

const Use = ({ name, children }: { name: string; children: ReactNode }) => (
    <div>
        <h3 className="mb-2 font-semibold">{name}</h3>
        {children}
    </div>
);
