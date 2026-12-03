import { addDays, today } from '../resources/js/dates';
import type { Contact, Day, Education, Moment, Subject, SubjectNumbers, Time } from '../resources/js/types/pages';

/* Invented people and subjects. Never copy real data into the preview. */

export const day = (days: number): Day => addDays(today(), days);

export const moment = (days: number, time: Time): Moment => `${day(days)}T${time}:00-03:00`;

export const lessonTime = (days: number, startsAt: Time, endsAt: Time) => ({
    startsAt: moment(days, startsAt),
    endsAt: moment(days, endsAt),
});

type Person = { name: string } & Contact & Education;

export const ana: Person = {
    name: 'Ana Souza',
    email: 'ana@example.com',
    phone: '21999990000',
    educationLevel: 'high_school',
    schoolYear: '2º',
    course: null,
};

export const bruno: Person = {
    name: "Bruno D'Ávila de Albuquerque Nascimento",
    email: 'bruno.davila.albuquerque.nascimento@example.com',
    phone: null,
    educationLevel: 'undergraduate',
    schoolYear: '1º',
    course: 'Física',
};

export const carla: Person = {
    name: 'Carla Dias',
    email: 'carla@example.com',
    phone: '2133330000',
    educationLevel: 'undergraduate',
    schoolYear: '3º',
    course: 'Matemática',
};

export const subjects: Subject[] = [
    {
        id: 1,
        name: 'Ciência de Dados',
        color: '#ecf47a',
        topics: [
            { id: 11, name: 'Estatística Descritiva' },
            { id: 12, name: 'Visualização de Dados' },
        ],
    },
    {
        id: 2,
        name: 'Computação',
        color: '#ffc555',
        topics: [
            { id: 21, name: 'Algoritmos' },
            { id: 22, name: 'Python' },
        ],
    },
    {
        id: 3,
        name: 'Física',
        color: '#beff8b',
        topics: [
            { id: 31, name: 'Cinemática' },
            { id: 32, name: 'Outros - Física' },
        ],
    },
    {
        id: 4,
        name: 'Matemática',
        color: '#ff8aef',
        topics: [
            { id: 41, name: 'Análise Combinatória' },
            { id: 42, name: 'Logaritmos' },
            { id: 43, name: 'Trigonometria' },
            { id: 44, name: 'Outros - Matemática' },
        ],
    },
];

const label = (index: number) => ({ name: subjects[index]!.name, color: subjects[index]!.color });

export const computing = label(1);
export const physics = label(2);
export const mathematics = label(3);

export const subjectNumbers: SubjectNumbers[] = subjects.map((subject, index) => ({
    ...subject,
    offeredNow: index * 7,
    offeredEver: index * 120 + 8,
    lessonsGiven: index * 43,
    topics: subject.topics.map((topic, position) => ({
        ...topic,
        offeredNow: index * 4 + position,
        offeredEver: index * 60 + position,
        lessonsGiven: index * 20 + position,
    })),
}));
