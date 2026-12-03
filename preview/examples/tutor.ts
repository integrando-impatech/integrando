import type {
    AcceptLessonRequestForm,
    LessonRequestsData,
    OpenSlotsForm,
    PendingLessonRequest,
    TeachingForm,
    TutorData,
    TutorSlot,
} from '../../resources/js/types/pages';
import { ana, bruno, computing, day, lessonTime, mathematics, moment, subjectNumbers, subjects } from '../data';
import { page } from '../page';

const starts = [
    '07:00',
    '08:30',
    '10:00',
    '11:30',
    '13:00',
    '14:30',
    '16:00',
    '17:30',
    '19:00',
    '20:30',
    '22:00',
] as const;
const ends = [
    '08:00',
    '09:30',
    '11:00',
    '12:30',
    '14:00',
    '15:30',
    '17:00',
    '18:30',
    '20:00',
    '21:30',
    '23:00',
] as const;

const slots: TutorSlot[] = [
    { id: 1, ...lessonTime(0, '14:30', '15:30'), booked: true },
    { id: 2, ...lessonTime(4, '10:00', '11:00'), booked: true },
    { id: 3, ...lessonTime(4, '14:30', '15:30'), booked: false },
    { id: 4, ...lessonTime(9, '19:00', '20:00'), booked: false },
];

const empty: TutorData = {
    hours: { total: 0, until: day(-1) },
    subjects,
    teaching: { topicIds: [], meetLink: null },
    slotWindow: { from: day(3), until: day(21) },
    slotTimes: starts.map((startsAt, index) => ({ startsAt, endsAt: ends[index]! })),
    slots: [],
    otherTutors: [],
    lessons: [],
    subjectNumbers,
};

const full: TutorData = {
    ...empty,
    hours: { total: 47.375, until: day(-1) },
    teaching: { topicIds: [21, 42, 43], meetLink: 'https://meet.google.com/abc-defg-hij' },
    slots,
    otherTutors: [
        { day: day(2), count: 1 },
        { day: day(4), count: 3 },
        { day: day(5), count: 12 },
    ],
    lessons: [
        {
            id: 1,
            student: ana,
            subject: mathematics,
            topic: 'Logaritmos',
            note: 'Não entendo a mudança de base.',
            ...lessonTime(0, '14:30', '15:30'),
            canCancel: false,
        },
        {
            id: 2,
            student: bruno,
            subject: computing,
            topic: null,
            note: null,
            ...lessonTime(4, '10:00', '11:00'),
            canCancel: true,
        },
    ],
};

const requests: PendingLessonRequest[] = [
    {
        id: 1,
        student: { name: bruno.name, educationLevel: 'undergraduate', schoolYear: '1º', course: 'Física' },
        subject: { name: 'Física', color: '#beff8b' },
        topic: 'Cinemática',
        weekday: null,
        fromTime: null,
        untilTime: null,
        note: null,
        createdAt: moment(-9, '09:12'),
        canAccept: false,
    },
    {
        id: 2,
        student: { name: ana.name, educationLevel: 'high_school', schoolYear: '2º', course: null },
        subject: mathematics,
        topic: 'Trigonometria',
        weekday: null,
        fromTime: '18:00',
        untilTime: '22:00',
        note: 'Tenho uma prova no fim do mês e não entendo o ciclo trigonométrico.',
        createdAt: moment(-2, '18:40'),
        canAccept: true,
    },
    {
        id: 3,
        student: { name: 'Fábio Lima', educationLevel: 'high_school', schoolYear: '3º', course: null },
        subject: mathematics,
        topic: null,
        weekday: 'saturday',
        fromTime: null,
        untilTime: null,
        note: null,
        createdAt: moment(-1, '11:05'),
        canAccept: true,
    },
];

const freeSlots = slots.filter((slot) => !slot.booked).map(({ id, startsAt, endsAt }) => ({ id, startsAt, endsAt }));

export const tutorPages = [
    page<TutorData, TeachingForm & OpenSlotsForm>({
        title: 'Tutor area',
        component: 'Tutor',
        path: '/tutor',
        role: 'tutor',
        examples: {
            full: { data: full },
            'new tutor': { data: empty },
            'errors in the subjects and the link': {
                data: full,
                errors: {
                    topic_ids: 'Um dos conteúdos não está mais disponível. Recarregue a página.',
                    meet_link: 'Informe um link do Google Meet, como https://meet.google.com/abc-defg-hij.',
                },
                press: ['Salvar Matérias e Link'],
            },
            'errors in the availability slots': {
                data: full,
                errors: { times: 'Escolha apenas os horários da lista.' },
                // The first button is the first day on which the tutor can open slots.
                press: [String(Number(full.slotWindow.from.slice(8))), 'Salvar Horários'],
            },
        },
    }),
    page<LessonRequestsData, AcceptLessonRequestForm>({
        title: 'Lesson requests, as a tutor',
        component: 'LessonRequests',
        path: '/solicitacoes',
        role: 'tutor',
        examples: {
            full: { data: { requests, freeSlots } },
            'without a free slot': { data: { requests, freeSlots: [] } },
            empty: { data: { requests: [], freeSlots } },
            'field errors': {
                data: { requests, freeSlots },
                errors: { availability_slot_id: 'Escolha um horário.' },
                press: ['Aceitar', 'Marcar a aula'],
            },
            'another tutor was faster': {
                data: { requests: requests.slice(0, 2), freeSlots },
                message: {
                    type: 'error',
                    text: 'Esta solicitação não está mais pendente. Outra pessoa a aceitou ou o aluno a cancelou.',
                },
            },
        },
    }),
    page<LessonRequestsData>({
        title: 'Lesson requests, as an admin',
        component: 'LessonRequests',
        path: '/solicitacoes',
        role: 'admin',
        examples: {
            full: {
                data: { requests: requests.map((request) => ({ ...request, canAccept: false })), freeSlots: null },
            },
            empty: { data: { requests: [], freeSlots: null } },
        },
    }),
];
