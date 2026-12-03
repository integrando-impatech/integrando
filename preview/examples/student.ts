import { formatLongDate } from '../../resources/js/dates';
import type { BookLessonForm, LessonRequestForm, StudentData, StudentLesson } from '../../resources/js/types/pages';
import { computing, day, lessonTime, mathematics, moment, physics, subjects } from '../data';
import { page } from '../page';

const times = [
    lessonTime(2, '10:00', '11:00'),
    lessonTime(2, '14:30', '15:30'),
    lessonTime(4, '07:00', '08:00'),
    lessonTime(9, '19:00', '20:00'),
    lessonTime(9, '20:30', '21:30'),
    lessonTime(9, '22:00', '23:00'),
];

const lessons: StudentLesson[] = [
    {
        id: 1,
        tutorName: 'Carla Dias',
        subject: mathematics,
        topic: 'Logaritmos',
        ...lessonTime(0, '14:30', '15:30'),
        meetLink: 'https://meet.google.com/abc-defg-hij',
        canCancel: false,
    },
    {
        id: 2,
        tutorName: 'Davi Melo',
        subject: computing,
        topic: 'Python',
        ...lessonTime(6, '10:00', '11:00'),
        meetLink: null,
        canCancel: true,
    },
];

const limits = { upcomingLessons: 3, pendingRequests: 3 };

const full = (query: URLSearchParams): StudentData => {
    const topicId = Number(query.get('conteudo')) || null;

    return {
        subjects,
        chosenTopicId: topicId,
        // Nobody teaches the topics of "Física" in this example.
        times: topicId && Math.floor(topicId / 10) !== 3 ? times : topicId ? [] : null,
        lessons,
        lessonRequests: [
            {
                id: 1,
                subject: physics,
                topic: null,
                weekday: null,
                fromTime: null,
                untilTime: null,
                note: null,
                status: 'pending',
                createdAt: moment(-1, '09:12'),
            },
            {
                id: 2,
                subject: mathematics,
                topic: 'Trigonometria',
                weekday: 'saturday',
                fromTime: '10:00',
                untilTime: '12:00',
                note: 'Tenho uma prova no fim do mês e não entendo o ciclo trigonométrico.',
                status: 'accepted',
                createdAt: moment(-20, '18:40'),
            },
            {
                id: 3,
                subject: computing,
                topic: 'Algoritmos',
                weekday: null,
                fromTime: '18:00',
                untilTime: null,
                note: null,
                status: 'cancelled',
                createdAt: moment(-41, '11:05'),
            },
        ],
        limits,
    };
};

const empty: StudentData = { subjects, chosenTopicId: null, times: null, lessons: [], lessonRequests: [], limits };

export const studentPages = [
    page<StudentData, BookLessonForm & LessonRequestForm>({
        title: 'Student area',
        component: 'Student',
        path: '/aluno',
        role: 'student',
        examples: {
            full: { data: full },
            empty: { data: empty },
            'topic with free times': { data: { ...empty, chosenTopicId: 42, times } },
            'topic without free times': { data: { ...empty, chosenTopicId: 31, times: [] } },
            'limit of lessons': {
                data: (query) => ({
                    ...full(query),
                    lessons: [...lessons, { ...lessons[1]!, id: 3, ...lessonTime(8, '10:00', '11:00') }],
                }),
            },
            'errors in the booking': {
                data: { ...empty, chosenTopicId: 42, times },
                errors: {
                    topic_id: 'Preencha o campo conteúdo.',
                    starts_at: 'Preencha o campo horário.',
                    note: 'Preencha o campo recado para o tutor.',
                },
                press: [`${formatLongDate(day(2))}, 2 horários livres`, '10h00 às 11h00', 'Confirmar Agendamento'],
            },
            'errors in the lesson request': {
                data: (query) => ({ ...full(query), lessons: [] }),
                errors: {
                    subject_id: 'Preencha o campo matéria.',
                    note: 'O campo observação deve ter no máximo 500 caracteres.',
                    until_time: 'O horário final deve ser depois do inicial.',
                },
                press: ['Solicitar uma aula', 'Solicitar aula'],
            },
            'someone took the time first': {
                data: { ...empty, chosenTopicId: 42, times },
                message: { type: 'error', text: 'Este horário acabou de ser ocupado. Escolha outro.' },
            },
        },
    }),
];
