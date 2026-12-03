import { faKey } from '@fortawesome/free-solid-svg-icons';

import { EmailForm } from '../components/EmailForm';
import { AccountLayout } from '../components/Layouts';
import { TextLink } from '../components/TextLink';
import { routes } from '../routes';

export default function ForgotPassword() {
    return (
        <AccountLayout title="Esqueci minha senha" icon={faKey}>
            <p className="mb-5">
                Digite o e-mail da sua conta. Enviamos um link para você escolher uma nova senha. Confira também o spam.
            </p>
            <EmailForm action={routes.forgotPassword} button="Enviar o link" />
            <p className="mt-8 text-center">
                <TextLink href={routes.login}>Voltar ao login</TextLink>
            </p>
        </AccountLayout>
    );
}
