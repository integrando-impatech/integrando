import type {
    ConfirmEmailData,
    ErrorData,
    ForgotPasswordForm,
    HomeData,
    LoginForm,
    MyDataData,
    MyDataForm,
    PasswordForm,
    ResetPasswordData,
    ResetPasswordForm,
    SignUpData,
    SignUpForm,
} from '../../resources/js/types/pages';
import { ana, carla } from '../data';
import { page } from '../page';

const refusedPassword = 'A senha deve ter pelo menos 8 caracteres.';

export const visitorPages = [
    page<HomeData>({
        title: 'Home',
        component: 'Home',
        path: '/',
        role: null,
        examples: { full: { data: { studentCount: 1234 } }, 'no students': { data: { studentCount: 0 } } },
    }),
    page<object>({
        title: 'Timeline',
        component: 'Timeline',
        path: '/linha-do-tempo',
        role: null,
        examples: { full: { data: {} } },
    }),
    page<object, LoginForm>({
        title: 'Login',
        component: 'Login',
        path: '/entrar',
        role: null,
        examples: {
            empty: { data: {} },
            'wrong password': { data: {}, errors: { email: 'E-mail ou senha incorretos.' }, press: ['Entrar'] },
            'too many attempts': {
                data: {},
                errors: { email: 'Muitas tentativas. Espere 42 segundos e tente de novo.' },
                press: ['Entrar'],
            },
            suspended: {
                data: {},
                errors: {
                    email: 'Sua conta está suspensa até 20/12/2026, 14h30. Se precisar de ajuda, escreva para extensao@impatech.edu.br.',
                },
                press: ['Entrar'],
            },
            'after the confirmation': {
                data: {},
                message: { type: 'success', text: 'E-mail confirmado! Agora você já pode entrar.' },
            },
        },
    }),
    page<SignUpData, SignUpForm>({
        title: 'Sign-up',
        component: 'SignUp',
        path: '/cadastro',
        role: null,
        examples: {
            empty: { data: { referralCode: null, sentTo: null } },
            'referral link': { data: { referralCode: 'carla-2026', sentTo: null } },
            'field errors': {
                data: { referralCode: 'carla-2025', sentTo: null },
                errors: {
                    name: 'Informe o nome.',
                    email: 'Use um endereço do Gmail, que termina em @gmail.com.',
                    phone: 'Informe o telefone com o DDD, como (21) 99999-9999.',
                    password: refusedPassword,
                    state: 'Informe o estado.',
                    city: 'Informe o município.',
                    education_level: 'Informe se você é do ensino médio ou da graduação.',
                    referral_code: 'Este link de afiliado não existe. Corrija o código ou apague-o para continuar.',
                    terms: 'Leia e aceite os termos de uso para se cadastrar.',
                },
                press: ['Cadastrar'],
            },
            sent: { data: { referralCode: null, sentTo: 'ana@example.com' } },
        },
    }),
    page<ConfirmEmailData, ForgotPasswordForm>({
        title: 'Email confirmation',
        component: 'ConfirmEmail',
        path: '/confirmar-email',
        role: null,
        examples: {
            'good link': { data: { link: 'valid' } },
            'expired link': { data: { link: 'invalid' } },
            'without a link': { data: { link: null } },
            'field errors': {
                data: { link: null },
                errors: { email: 'Informe um e-mail válido.' },
                press: ['Pedir outro e-mail'],
            },
        },
    }),
    page<object, ForgotPasswordForm>({
        title: 'Forgotten password',
        component: 'ForgotPassword',
        path: '/esqueci-a-senha',
        role: null,
        examples: {
            empty: { data: {} },
            'field errors': { data: {}, errors: { email: 'Informe um e-mail válido.' }, press: ['Enviar o link'] },
            sent: {
                data: {},
                message: {
                    type: 'success',
                    text: 'Se este endereço tem uma conta, ele recebe um link para escolher uma nova senha em alguns minutos.',
                },
            },
        },
    }),
    page<ResetPasswordData, ResetPasswordForm>({
        title: 'New password',
        component: 'ResetPassword',
        path: '/redefinir-senha',
        role: null,
        examples: {
            'good link': { data: { link: 'valid', email: 'ana@example.com' } },
            'expired link': { data: { link: 'invalid', email: null } },
            'field errors': {
                data: { link: 'valid', email: 'ana@example.com' },
                errors: { password: refusedPassword },
                press: ['Salvar a nova senha'],
            },
        },
    }),
    page<MyDataData, MyDataForm & PasswordForm>({
        title: 'My data, as a student',
        component: 'MyData',
        path: '/meus-dados',
        role: 'student',
        examples: {
            full: {
                data: {
                    account: { ...ana, state: 'RJ', city: 'Rio de Janeiro' },
                    lessonNumbers: { lessons: 12, subjects: 3 },
                },
            },
            'old account without data': {
                data: {
                    account: {
                        ...ana,
                        phone: null,
                        state: '',
                        city: '',
                        educationLevel: '',
                        schoolYear: '',
                    },
                    lessonNumbers: { lessons: 0, subjects: 0 },
                },
            },
            'errors in the data': {
                data: {
                    account: { ...ana, state: 'RJ', city: 'Rio de Janeiro' },
                    lessonNumbers: { lessons: 12, subjects: 3 },
                },
                errors: { name: 'Informe o nome.', phone: 'Informe o telefone com o DDD, como (21) 99999-9999.' },
                press: ['Salvar os dados'],
            },
            'errors in the password': {
                data: {
                    account: { ...ana, state: 'RJ', city: 'Rio de Janeiro' },
                    lessonNumbers: { lessons: 12, subjects: 3 },
                },
                errors: { current_password: 'A senha atual está incorreta.', password: 'As senhas não são iguais.' },
                press: ['Alterar a senha'],
            },
        },
    }),
    page<MyDataData, MyDataForm & PasswordForm>({
        title: 'My data, as a tutor',
        component: 'MyData',
        path: '/meus-dados',
        role: 'tutor',
        examples: { full: { data: { account: { ...carla, state: 'SP', city: 'Campinas' }, lessonNumbers: null } } },
    }),
    page<MyDataData, MyDataForm & PasswordForm>({
        title: 'My data, as an admin',
        component: 'MyData',
        path: '/meus-dados',
        role: 'admin',
        examples: {
            'without place and education': {
                data: {
                    account: {
                        name: 'Elisa Moreira',
                        email: 'admin@example.com',
                        phone: null,
                        state: '',
                        city: '',
                        educationLevel: '',
                        schoolYear: '',
                        course: null,
                    },
                    lessonNumbers: null,
                },
            },
        },
    }),
    page<ErrorData>({
        title: 'Error page',
        component: 'Error',
        path: '/erro',
        role: null,
        examples: {
            'not found': { data: { status: 404 } },
            'no permission': { data: { status: 403 } },
            'expired page': { data: { status: 419 } },
            'too many requests': { data: { status: 429 } },
            'server error': { data: { status: 500 } },
            maintenance: { data: { status: 503 } },
        },
    }),
];
