import { faGraduationCap, faRightToBracket } from '@fortawesome/free-solid-svg-icons';
import { useForm } from '@inertiajs/react';

import { Button } from '../components/Button';
import { TextField } from '../components/Field';
import { Form } from '../components/Form';
import { AccountLayout } from '../components/Layouts';
import { TextLink } from '../components/TextLink';
import { goToFirstError } from '../forms';
import { routes } from '../routes';
import type { LoginForm } from '../types/pages';

export default function Login() {
    const form = useForm<LoginForm>({ email: '', password: '' });

    return (
        <AccountLayout title="Login" icon={faGraduationCap}>
            <Form
                onSubmit={() =>
                    form.post(routes.login, {
                        onError: () => {
                            form.reset('password');
                            goToFirstError();
                        },
                    })
                }
            >
                <TextField
                    label="E-mail"
                    type="email"
                    value={form.data.email}
                    error={form.errors.email}
                    onChange={(email) => form.setData('email', email)}
                    autoComplete="username"
                    required
                />
                <TextField
                    label="Senha"
                    type="password"
                    value={form.data.password}
                    error={form.errors.password}
                    onChange={(password) => form.setData('password', password)}
                    autoComplete="current-password"
                    required
                />
                <div className="flex justify-center pt-2">
                    <Button type="submit" icon={faRightToBracket} loading={form.processing}>
                        Entrar
                    </Button>
                </div>
            </Form>
            <div className="mt-8 space-y-2 text-center">
                <p>
                    <TextLink href={routes.forgotPassword}>Esqueci minha senha</TextLink>
                </p>
                <p>
                    Não tem uma conta? <TextLink href={routes.signUp}>Cadastre-se aqui</TextLink>
                </p>
                <p>
                    Não recebeu o e-mail de confirmação? <TextLink href={routes.confirmEmail}>Peça outro</TextLink>
                </p>
            </div>
        </AccountLayout>
    );
}
