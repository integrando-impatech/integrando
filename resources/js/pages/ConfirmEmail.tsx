import { faCheck, faEnvelopeCircleCheck } from '@fortawesome/free-solid-svg-icons';
import { useForm, usePage } from '@inertiajs/react';

import { Alert } from '../components/Alert';
import { Button } from '../components/Button';
import { EmailForm } from '../components/EmailForm';
import { Form } from '../components/Form';
import { AccountLayout } from '../components/Layouts';
import { TextLink } from '../components/TextLink';
import { routes } from '../routes';
import type { ConfirmEmailData } from '../types/pages';

export default function ConfirmEmail({ link }: ConfirmEmailData) {
    const { url } = usePage();
    const form = useForm({});

    return (
        <AccountLayout title="Confirme seu e-mail" icon={faEnvelopeCircleCheck}>
            {link === 'valid' ? (
                <Form onSubmit={() => form.post(url)}>
                    <p className="text-center">Falta só um passo para você usar sua conta.</p>
                    <div className="flex justify-center">
                        <Button type="submit" icon={faCheck} loading={form.processing}>
                            Confirmar minha conta
                        </Button>
                    </div>
                </Form>
            ) : (
                <>
                    <div className="mb-5">
                        {link === 'invalid' ? (
                            <Alert look="warning">
                                Este link não funciona mais, porque expirou ou porque alguém já o usou. Se sua conta já
                                está confirmada, é só entrar.
                            </Alert>
                        ) : (
                            <p>Não recebeu o e-mail de confirmação? Confira também o spam, ou peça outro.</p>
                        )}
                    </div>
                    <EmailForm action={routes.resendConfirmation} button="Pedir outro e-mail" />
                </>
            )}
            <p className="mt-8 text-center">
                <TextLink href={routes.login}>Ir para o login</TextLink>
            </p>
        </AccountLayout>
    );
}
