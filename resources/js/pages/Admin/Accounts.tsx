import {
    faGraduationCap,
    faLocationDot,
    faMagnifyingGlass,
    faPlus,
    faUser,
    faUserSlash,
} from '@fortawesome/free-solid-svg-icons';
import { useForm } from '@inertiajs/react';

import { AccountActions } from '../../components/AccountActions';
import { Alert } from '../../components/Alert';
import { Badge } from '../../components/Badge';
import { Button } from '../../components/Button';
import { Card } from '../../components/Card';
import { ContactDetails } from '../../components/ContactDetails';
import { TextField } from '../../components/Field';
import { Form } from '../../components/Form';
import { SiteLayout } from '../../components/Layouts';
import { Detail, EmptyState } from '../../components/LessonCard';
import { PageBanner } from '../../components/Titles';
import { formatDate, formatTime } from '../../dates';
import { formatEducation } from '../../education';
import { routes } from '../../routes';
import type { Account, AccountsData, AccountSearchForm, Role } from '../../types/pages';

const roleNames: Record<Role, string> = { student: 'Aluno', tutor: 'Tutor', admin: 'Administrador' };

export default function Accounts({ search, accounts, more }: AccountsData) {
    const form = useForm<AccountSearchForm>({ busca: search });

    return (
        <SiteLayout title="Contas">
            <PageBanner title="Gerenciar Contas" lead="Busque, visualize e gerencie contas de usuários" />
            <div className="mx-auto w-full max-w-4xl space-y-6 px-4 py-10">
                <div className="flex justify-end">
                    <Button href={routes.newTutor} look="success" icon={faPlus}>
                        Criar conta de tutor
                    </Button>
                </div>
                <Card title="Buscar usuário" icon={faMagnifyingGlass}>
                    <Form onSubmit={() => form.get(routes.accounts, { preserveState: true })}>
                        <div className="flex flex-wrap items-end gap-4">
                            <div className="min-w-60 flex-1">
                                <TextField
                                    label="Parte do nome ou do e-mail"
                                    type="search"
                                    value={form.data.busca}
                                    onChange={(text) => form.setData('busca', text)}
                                />
                            </div>
                            <Button type="submit" icon={faMagnifyingGlass} loading={form.processing}>
                                Buscar
                            </Button>
                        </div>
                    </Form>
                </Card>
                {accounts === null ? (
                    <EmptyState icon={faMagnifyingGlass} title="Buscar usuário">
                        Digite uma parte do nome ou do e-mail no campo acima.
                    </EmptyState>
                ) : accounts.length === 0 ? (
                    <EmptyState icon={faUserSlash} title="Nenhuma conta encontrada">
                        Nenhum nome ou e-mail contém "{search}".
                    </EmptyState>
                ) : (
                    <ul className="space-y-5">
                        {accounts.map((account) => (
                            <AccountItem key={account.id} account={account} />
                        ))}
                    </ul>
                )}
                {more && (
                    <Alert look="info">Há mais contas com este texto. Digite mais letras para encontrá-las.</Alert>
                )}
            </div>
        </SiteLayout>
    );
}

const AccountItem = ({ account }: { account: Account }) => (
    <li>
        <Card>
            <div className="mb-3 flex flex-wrap items-center gap-2">
                <h2 className="mr-auto text-xl font-semibold text-secondary-dark">{account.name}</h2>
                <Badge look="highlight">{roleNames[account.role]}</Badge>
                {!account.confirmed && <Badge>E-mail não confirmado</Badge>}
                {account.suspendedUntil && (
                    <Badge look="danger">
                        Suspenso até {formatDate(account.suspendedUntil)}, {formatTime(account.suspendedUntil)}
                    </Badge>
                )}
            </div>
            <ul className="mb-5 grid gap-x-6 gap-y-2 sm:grid-cols-2">
                <Detail icon={faUser} label="Contato">
                    <ContactDetails person={account} />
                </Detail>
                <Detail icon={faLocationDot} label="Lugar">
                    {account.city ? `${account.city}, ${account.state}` : 'Não informado'}
                </Detail>
                <Detail icon={faGraduationCap} label="Formação">
                    {formatEducation(account)}
                </Detail>
            </ul>
            <AccountActions account={account} />
        </Card>
    </li>
);
