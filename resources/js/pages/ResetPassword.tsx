import { faFloppyDisk, faKey } from '@fortawesome/free-solid-svg-icons';
import { useForm, usePage } from '@inertiajs/react';

import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { TextField } from '../components/Field';
import { Form } from '../components/Form';
import { AccountLayout } from '../components/Layouts';
import { NewPasswordFields } from '../components/NewPasswordFields';
import { goToFirstError } from '../forms';
import { routes } from '../routes';
import type { ResetPasswordData, ResetPasswordForm } from '../types/pages';

export default function ResetPassword({ link, email }: ResetPasswordData) {
    const { url } = usePage();
    const form = useForm<ResetPasswordForm>({ password: '', password_confirmation: '' });

    return (
        <AccountLayout title="Escolha uma nova senha" icon={faKey}>
            {link === 'valid' ? (
                <Form onSubmit={() => form.post(url, { onError: goToFirstError })}>
                    {/* With the address, a password manager knows which account changes. */}
                    <TextField label="E-mail" type="email" value={email ?? ''} autoComplete="username" readOnly />
                    <NewPasswordFields values={form.data} errors={form.errors} onChange={form.setData} />
                    <div className="flex justify-center pt-2">
                        <Button type="submit" icon={faFloppyDisk} loading={form.processing}>
                            Salvar a nova senha
                        </Button>
                    </div>
                </Form>
            ) : (
                <>
                    <Alert look="warning">
                        Este link não funciona mais, porque expirou ou porque alguém já o usou. Peça outro para
                        continuar.
                    </Alert>
                    <div className="mt-6 flex justify-center">
                        <Button href={routes.forgotPassword}>Pedir outro link</Button>
                    </div>
                </>
            )}
        </AccountLayout>
    );
}
