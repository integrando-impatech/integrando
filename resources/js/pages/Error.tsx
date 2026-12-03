import { Button } from '../components/Button';
import { SiteLayout } from '../components/Layouts';
import { routes } from '../routes';
import type { ErrorData } from '../types/pages';

const texts: Record<ErrorData['status'], { title: string; text: string }> = {
    403: { title: 'Acesso negado', text: 'Sua conta não pode abrir esta página.' },
    404: { title: 'Página não encontrada', text: 'Este endereço não existe ou mudou.' },
    419: {
        title: 'A página expirou',
        text: 'Você ficou muito tempo sem usar a página. Abra-a de novo e repita a ação.',
    },
    429: {
        title: 'Muitas tentativas',
        text: 'Você fez muitos pedidos em pouco tempo. Espere um minuto e tente de novo.',
    },
    500: { title: 'Algo deu errado', text: 'O erro foi registrado. Tente de novo em alguns minutos.' },
    503: { title: 'Site em manutenção', text: 'Voltamos em breve.' },
};

export default function ErrorPage({ status }: ErrorData) {
    const { title, text } = texts[status];

    return (
        <SiteLayout title={title}>
            <div className="m-auto px-4 py-16 text-center">
                <p className="inline-block rounded-full bg-mathematics px-5 py-1 text-3xl font-bold">{status}</p>
                <h1 className="mt-6 mb-3 text-3xl font-bold">{title}</h1>
                <p className="mb-8">{text}</p>
                <Button href={routes.home}>Voltar ao início</Button>
            </div>
        </SiteLayout>
    );
}
