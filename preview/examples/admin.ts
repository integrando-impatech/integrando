import type {
    Account,
    AccountsData,
    DashboardData,
    HoursReportData,
    LessonsData,
    NewPasswordForm,
    NewTutorForm,
    PeriodForm,
    RemoveAccountForm,
    SuspendForm,
    TutorDetailsData,
} from '../../resources/js/types/pages';
import { ana, bruno, carla, computing, day, lessonTime, mathematics, moment, subjectNumbers } from '../data';
import { page } from '../page';

const accounts: Account[] = [
    {
        ...ana,
        id: 1,
        role: 'student',
        state: 'RJ',
        city: 'Rio de Janeiro',
        confirmed: true,
        suspendedUntil: null,
        isSelf: false,
    },
    {
        ...bruno,
        id: 2,
        role: 'student',
        state: 'SP',
        city: 'Campinas',
        confirmed: false,
        suspendedUntil: moment(5, '14:30'),
        isSelf: false,
    },
    {
        ...carla,
        id: 3,
        role: 'tutor',
        state: 'RJ',
        city: 'Niterói',
        confirmed: true,
        suspendedUntil: null,
        isSelf: false,
    },
    {
        id: 4,
        name: 'Elisa Moreira',
        email: 'admin@example.com',
        phone: null,
        role: 'admin',
        state: '',
        city: '',
        educationLevel: '',
        schoolYear: '',
        course: null,
        confirmed: true,
        suspendedUntil: null,
        isSelf: true,
    },
];

const report: HoursReportData = {
    from: day(-7),
    until: day(0),
    tutors: [
        { id: 3, name: carla.name, email: carla.email, lessons: 4, unusedSlots: 3, hours: 7 },
        { id: 5, name: 'Davi Melo', email: 'davi@example.com', lessons: 1, unusedSlots: 1, hours: 1.375 },
        { id: 6, name: 'Alan Reis', email: 'alan@example.com', lessons: 0, unusedSlots: 0, hours: 0 },
    ],
};

const details: TutorDetailsData = {
    tutor: {
        ...carla,
        id: 3,
        state: 'RJ',
        city: 'Niterói',
        meetLink: 'https://meet.google.com/abc-defg-hij',
        teaching: [
            { ...computing, topics: ['Python'] },
            { ...mathematics, topics: ['Logaritmos', 'Trigonometria'] },
        ],
    },
    period: '7',
    from: day(-7),
    until: day(0),
    hours: { lessons: 1, unusedSlots: 1, hours: 2 },
    slots: [
        { id: 3, ...lessonTime(-1, '10:00', '11:00'), state: 'given', hours: 1 },
        { id: 2, ...lessonTime(-3, '14:30', '15:30'), state: 'cancelled', hours: 0 },
        { id: 1, ...lessonTime(-5, '19:00', '20:00'), state: 'unused', hours: 1 },
    ],
    lessons: [
        {
            id: 2,
            student: ana.name,
            subject: mathematics,
            topic: 'Logaritmos',
            ...lessonTime(-1, '10:00', '11:00'),
            cancelledAt: null,
        },
        {
            id: 1,
            student: null,
            subject: computing,
            topic: null,
            ...lessonTime(-3, '14:30', '15:30'),
            cancelledAt: moment(-4, '08:00'),
        },
    ],
};

export const adminPages = [
    page<DashboardData>({
        title: 'Admin dashboard',
        component: 'Admin/Dashboard',
        path: '/admin',
        role: 'admin',
        examples: {
            full: {
                data: {
                    numbers: { upcomingLessons: 23, availableTutors: 14, tutors: 48, students: 1234 },
                    availableTutors: [
                        { day: day(1), count: 1 },
                        { day: day(3), count: 9 },
                        { day: day(4), count: 14 },
                    ],
                    subjectNumbers,
                },
            },
            empty: {
                data: {
                    numbers: { upcomingLessons: 0, availableTutors: 0, tutors: 0, students: 0 },
                    availableTutors: [],
                    subjectNumbers: [],
                },
            },
        },
    }),
    page<LessonsData>({
        title: 'Lessons of a date',
        component: 'Admin/Lessons',
        path: '/admin/aulas',
        role: 'admin',
        examples: {
            full: {
                data: {
                    day: day(0),
                    lessons: [
                        {
                            id: 1,
                            ...lessonTime(0, '10:00', '11:00'),
                            subject: mathematics,
                            topic: 'Logaritmos',
                            cancelledAt: null,
                            tutor: carla,
                            student: ana,
                        },
                        {
                            id: 2,
                            ...lessonTime(0, '14:30', '15:30'),
                            subject: computing,
                            topic: null,
                            cancelledAt: moment(-2, '08:00'),
                            tutor: carla,
                            student: bruno,
                        },
                        {
                            id: 3,
                            ...lessonTime(0, '19:00', '20:00'),
                            subject: mathematics,
                            topic: 'Trigonometria',
                            cancelledAt: null,
                            tutor: carla,
                            student: null,
                        },
                    ],
                },
            },
            empty: { data: { day: day(0), lessons: [] } },
        },
    }),
    page<AccountsData, NewPasswordForm & SuspendForm & RemoveAccountForm>({
        title: 'Accounts',
        component: 'Admin/Accounts',
        path: '/admin/contas',
        role: 'admin',
        examples: {
            full: { data: { search: 'a', accounts, more: true } },
            'before a search': { data: { search: '', accounts: null, more: false } },
            'nothing found': { data: { search: 'xyz', accounts: [], more: false } },
            'errors in the new password': {
                data: { search: 'a', accounts, more: false },
                errors: { password: 'A senha deve ter pelo menos 8 caracteres.' },
                press: ['Nova senha', 'Salvar a nova senha'],
            },
            'errors in the suspension': {
                data: { search: 'a', accounts, more: false },
                errors: { days: 'Informe pelo menos 1 dia.' },
                press: ['Suspender', 'Suspender a conta'],
            },
            'errors in the removal': {
                data: { search: 'a', accounts, more: false },
                errors: { email: 'Digite o e-mail desta conta para confirmar.' },
                press: ['Remover', 'Remover para sempre'],
            },
            'tutor who must stay': {
                data: { search: 'carla', accounts: accounts.slice(2, 3), more: false },
                errors: {
                    account:
                        'Este tutor já tem horários que passaram, e as horas de extensão dele podem precisar de um certificado. Suspenda a conta em vez de removê-la.',
                },
                press: ['Remover', 'Remover para sempre'],
            },
        },
    }),
    page<object, NewTutorForm>({
        title: 'New tutor',
        component: 'Admin/NewTutor',
        path: '/admin/novo-tutor',
        role: 'admin',
        examples: {
            empty: { data: {} },
            'field errors': {
                data: {},
                errors: {
                    name: 'Informe o nome.',
                    email: 'Use um endereço que termina em @gmail.com ou @impatech.edu.br.',
                    state: 'Informe o estado.',
                    city: 'Informe o município.',
                    education_level: 'Informe a formação.',
                },
                press: ['Criar a conta'],
            },
        },
    }),
    page<HoursReportData, PeriodForm>({
        title: 'Hours report',
        component: 'Admin/HoursReport',
        path: '/admin/horas',
        role: 'admin',
        examples: {
            full: { data: report },
            empty: { data: { ...report, tutors: [] } },
            'field errors': {
                data: report,
                errors: { fim: 'A data final precisa ser depois da data inicial.' },
                press: ['Filtrar'],
            },
        },
    }),
    page<TutorDetailsData>({
        title: 'Details of one tutor',
        component: 'Admin/TutorDetails',
        path: '/admin/tutores/3',
        role: 'admin',
        examples: {
            full: { data: details },
            empty: {
                data: {
                    ...details,
                    tutor: { ...details.tutor, meetLink: null, teaching: [] },
                    hours: { lessons: 0, unusedSlots: 0, hours: 0 },
                    slots: [],
                    lessons: [],
                },
            },
        },
    }),
];
