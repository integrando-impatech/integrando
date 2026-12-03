import type { Numbers, SubjectNumbers } from '../types/pages';
import { Accordion } from './Accordion';
import { Badge } from './Badge';
import { Cell, Table } from './Table';

/** How many lessons each subject offers and gave. A subject opens to show its topics. */
export function SubjectNumbersList({ subjects }: { subjects: SubjectNumbers[] }) {
    return (
        <>
            <div className="space-y-3">
                {subjects.map((subject) => (
                    <Accordion
                        key={subject.id}
                        color={subject.color}
                        title={
                            <span className="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                                <span className="font-semibold">{subject.name}</span>
                                <NumberBadges numbers={subject} />
                            </span>
                        }
                    >
                        {subject.topics.length > 0 ? (
                            <Table
                                caption={`Conteúdos de ${subject.name}`}
                                headers={['Conteúdo', 'Ofertadas agora', 'Total ofertadas', 'Aulas dadas']}
                            >
                                {subject.topics.map((topic) => (
                                    <tr key={topic.id}>
                                        <Cell>{topic.name}</Cell>
                                        <Cell>{topic.offeredNow}</Cell>
                                        <Cell>{topic.offeredEver}</Cell>
                                        <Cell>{topic.lessonsGiven}</Cell>
                                    </tr>
                                ))}
                            </Table>
                        ) : (
                            <p>Nenhum conteúdo específico cadastrado para esta matéria.</p>
                        )}
                    </Accordion>
                ))}
            </div>
            <p className="mt-4 text-sm text-neutral-700">
                "Ofertadas agora" são os horários livres dos próximos 30 dias. Um horário conta em todos os conteúdos
                que o tutor ensina.
            </p>
        </>
    );
}

const NumberBadges = ({ numbers }: { numbers: Numbers }) => (
    <span className="flex flex-wrap gap-2">
        <Badge look="info">Ofertadas agora: {numbers.offeredNow}</Badge>
        <Badge>Total ofertadas: {numbers.offeredEver}</Badge>
        <Badge look="success">Dadas: {numbers.lessonsGiven}</Badge>
    </span>
);
