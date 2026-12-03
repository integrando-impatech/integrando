import { faEnvelope, faUserPlus } from '@fortawesome/free-solid-svg-icons';
import { useForm } from '@inertiajs/react';

import { Button } from '../components/Button';
import { Checkbox, TextField } from '../components/Field';
import { Form } from '../components/Form';
import { AccountLayout } from '../components/Layouts';
import { PersonFields, PlaceAndEducationFields } from '../components/PersonalFields';
import { TextLink } from '../components/TextLink';
import { goToFirstError } from '../forms';
import { routes } from '../routes';
import type { SignUpData, SignUpForm } from '../types/pages';

export default function SignUp({ referralCode, sentTo }: SignUpData) {
    const form = useForm<SignUpForm>({
        name: '',
        email: '',
        phone: '',
        password: '',
        state: '',
        city: '',
        education_level: '',
        school_year: '',
        course: '',
        referral_code: referralCode ?? '',
        terms: false,
    });
    const setFields = (fields: Partial<SignUpForm>) => form.setData((data) => ({ ...data, ...fields }));

    if (sentTo) {
        return (
            <AccountLayout title="Confira seu e-mail" icon={faEnvelope}>
                <p className="text-center">
                    Enviamos um link de confirmação para <strong className="break-words">{sentTo}</strong>. Abra o
                    e-mail e confirme sua conta para entrar. Confira também o spam!
                </p>
                <p className="mt-6 text-center">
                    O e-mail não chegou? <TextLink href={routes.confirmEmail}>Peça outro</TextLink>
                </p>
            </AccountLayout>
        );
    }

    function signUp() {
        form.post(routes.signUp, {
            onError: () => {
                form.reset('password');
                goToFirstError();
            },
        });
    }

    return (
        <AccountLayout title="Criar Conta" icon={faUserPlus}>
            <Form onSubmit={signUp}>
                <PersonFields values={form.data} errors={form.errors} onChange={setFields} />
                <TextField
                    label="E-mail do Gmail"
                    type="email"
                    value={form.data.email}
                    error={form.errors.email}
                    hint="Use um endereço que termina em @gmail.com."
                    onChange={(email) => form.setData('email', email)}
                    autoComplete="username"
                    required
                />
                <TextField
                    label="Senha"
                    type="password"
                    value={form.data.password}
                    error={form.errors.password}
                    hint="A senha deve ter pelo menos 8 caracteres."
                    onChange={(password) => form.setData('password', password)}
                    autoComplete="new-password"
                    required
                />
                <PlaceAndEducationFields
                    values={form.data}
                    errors={form.errors}
                    onChange={setFields}
                    levels={['high_school', 'undergraduate']}
                />
                <TextField
                    label="Código do link de afiliado (opcional)"
                    value={form.data.referral_code}
                    error={form.errors.referral_code}
                    hint="Preenchido quando você chega pelo link de um tutor. Você pode apagar."
                    onChange={(code) => form.setData('referral_code', code)}
                    autoComplete="off"
                />
                <section aria-labelledby="terms" className="rounded-lg border border-neutral-300 bg-neutral-50 p-4">
                    <h2 id="terms" className="mb-2 font-semibold">
                        Termos de Uso
                    </h2>
                    <div className="space-y-3 text-sm">
                        <p>
                            Esse é um serviço gratuito e voluntário, e pode ser descontinuado a critério da instituição.
                            O uso da plataforma implica no aluno seguir postura de respeito aos tutores, segundo o
                            código de ética adotado no IMPA Tech.
                        </p>
                        <p>
                            Nossos tutores não oferecem cursos completos, nem resolução de provas ou listas de
                            exercícios, mas estão aqui para trabalhar dúvidas específicas.
                        </p>
                    </div>
                </section>
                <Checkbox
                    label="Li e concordo com os termos de uso acima"
                    checked={form.data.terms}
                    error={form.errors.terms}
                    onChange={(terms) => form.setData('terms', terms)}
                    required
                />
                <div className="flex justify-center pt-2">
                    <Button type="submit" icon={faUserPlus} loading={form.processing}>
                        Cadastrar
                    </Button>
                </div>
            </Form>
            <p className="mt-8 text-center">
                Já tem uma conta? <TextLink href={routes.login}>Faça login aqui</TextLink>
            </p>
        </AccountLayout>
    );
}
