import type { Day, Period } from './types/pages';

/*
 * The addresses of the site. Staging lives in a folder, so the server says with which path
 * every address starts.
 */
const base = document.querySelector<HTMLMetaElement>('meta[name="base-path"]')?.content ?? '';

const address = (path: string, query: Record<string, string | number> = {}) => {
    const text = new URLSearchParams(Object.entries(query).map(([key, value]) => [key, String(value)])).toString();

    return base + path + (text ? `?${text}` : '');
};

export const routes = {
    home: address('/'),
    timeline: address('/linha-do-tempo'),
    login: address('/entrar'),
    logout: address('/sair'),
    signUp: address('/cadastro'),
    confirmEmail: address('/confirmar-email'),
    resendConfirmation: address('/confirmar-email/reenviar'),
    forgotPassword: address('/esqueci-a-senha'),
    resetPassword: address('/redefinir-senha'),
    myData: address('/meus-dados'),
    myPassword: address('/meus-dados/senha'),

    student: address('/aluno'),
    studentWithTopic: (topicId: number) => address('/aluno', { conteudo: topicId }),
    bookLesson: address('/aluno/aulas'),
    cancelLessonAsStudent: (id: number) => address(`/aluno/aulas/${id}`),
    sendLessonRequest: address('/aluno/solicitacoes'),
    cancelLessonRequest: (id: number) => address(`/aluno/solicitacoes/${id}`),

    tutor: address('/tutor'),
    teaching: address('/tutor/ensino'),
    openSlots: address('/tutor/horarios'),
    removeSlot: (id: number) => address(`/tutor/horarios/${id}`),
    cancelLessonAsTutor: (id: number) => address(`/tutor/aulas/${id}`),
    lessonRequests: address('/solicitacoes'),
    acceptLessonRequest: (id: number) => address(`/solicitacoes/${id}/aceitar`),

    admin: address('/admin'),
    lessons: address('/admin/aulas'),
    lessonsOfDay: (day: Day) => address('/admin/aulas', { data: day }),
    cancelLessonAsAdmin: (id: number) => address(`/admin/aulas/${id}`),
    accounts: address('/admin/contas'),
    newPassword: (id: number) => address(`/admin/contas/${id}/senha`),
    suspension: (id: number) => address(`/admin/contas/${id}/suspensao`),
    removeAccount: (id: number) => address(`/admin/contas/${id}`),
    newTutor: address('/admin/novo-tutor'),
    hoursReport: address('/admin/horas'),
    tutorDetails: (id: number, period?: Period) => address(`/admin/tutores/${id}`, period ? { periodo: period } : {}),
};

export const publicFile = (path: string) => address(path);
