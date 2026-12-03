import { faInstagram, faXTwitter, faYoutube } from '@fortawesome/free-brands-svg-icons';
import { faComments, faEnvelope, faFileLines } from '@fortawesome/free-solid-svg-icons';
import type { ReactNode } from 'react';

import { publicFile } from '../routes';
import { Icon } from './Icon';

const networks = [
    { name: '@impa-tech', icon: faYoutube, href: 'https://www.youtube.com/@impa-tech', color: 'bg-data-science' },
    {
        name: '@impatech_oficial',
        icon: faInstagram,
        href: 'https://www.instagram.com/impatech_oficial',
        color: 'bg-mathematics',
    },
    { name: '@IMPA_Tech', icon: faXTwitter, href: 'https://x.com/IMPA_Tech', color: 'bg-physics' },
];

function Title({ children }: { children: string }) {
    return <h2 className="mb-4 inline-block border-b-3 border-computing pb-1 text-lg font-bold">{children}</h2>;
}

function Column({ children }: { children: ReactNode }) {
    return <div className="space-y-2">{children}</div>;
}

export function Footer() {
    return (
        <footer className="bg-[#212529] px-4 pt-12 text-white">
            <div className="mx-auto grid max-w-6xl gap-10 lg:grid-cols-3">
                <Column>
                    <Title>Sobre o Projeto</Title>
                    <p>
                        Projeto de extensão desenvolvido pelo IMPA Tech, em conjunto com seus alunos, sob coordenação e
                        supervisão institucional, que conecta estudantes do ensino médio e da graduação aos nossos
                        alunos, com o objetivo de oferecer suporte educacional e mentorias.
                    </p>
                </Column>
                <Column>
                    <Title>Contato</Title>
                    <p>
                        <a href="mailto:extensao@impatech.edu.br" className="underline">
                            <Icon icon={faEnvelope} /> extensao@impatech.edu.br
                        </a>
                    </p>
                    <p className="pb-6">
                        <a
                            href="https://impatech.zulipchat.com/join/nawz6sxq3psfkktxevsks/"
                            target="_blank"
                            rel="noreferrer"
                            className="underline"
                        >
                            <Icon icon={faComments} /> Chat no Zulip
                        </a>
                    </p>
                    <Title>Aviso de Privacidade</Title>
                    <p>
                        <a
                            href={publicFile('/termos_de_uso/aviso_externo_de_privacidade.pdf')}
                            target="_blank"
                            className="underline"
                        >
                            <Icon icon={faFileLines} /> Visualizar Política de Privacidade
                        </a>
                    </p>
                    <p>Não usamos cookies de terceiros, pois este site não rastreia seus usuários.</p>
                </Column>
                <Column>
                    <Title>Redes Sociais</Title>
                    <p>Siga o IMPA Tech nas redes sociais para ficar por dentro das novidades e oportunidades.</p>
                    <ul className="space-y-4 pt-3">
                        {networks.map((network) => (
                            <li key={network.name}>
                                <a
                                    href={network.href}
                                    target="_blank"
                                    rel="noreferrer"
                                    className={`inline-block rounded-full px-4 py-1.5 text-neutral-800 ${network.color}`}
                                >
                                    <Icon icon={network.icon} /> {network.name}
                                </a>
                            </li>
                        ))}
                    </ul>
                </Column>
            </div>
            <p className="mx-auto mt-8 max-w-6xl border-t border-neutral-600 py-4 text-center">
                © 2026 - Projeto de extensão do IMPA Tech.
            </p>
        </footer>
    );
}
