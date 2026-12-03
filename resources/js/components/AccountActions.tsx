import { faKey, faTrash, faUserCheck, faUserClock } from '@fortawesome/free-solid-svg-icons';
import { router, useForm } from '@inertiajs/react';
import { type ReactNode, useState } from 'react';

import { goToFirstError } from '../forms';
import { routes } from '../routes';
import type { Account, NewPasswordForm, RemoveAccountForm, SuspendForm } from '../types/pages';
import { Alert } from './Alert';
import { Button } from './Button';
import { TextField } from './Field';
import { Form } from './Form';
import { Modal } from './Modal';

type ActionProps = { account: Account; onClose: () => void };

/** What an admin can do with an account. Each action opens a window that says what will happen. */
export function AccountActions({ account }: { account: Account }) {
    const [open, setOpen] = useState<'password' | 'suspend' | 'remove' | null>(null);
    const close = () => setOpen(null);

    return (
        <div className="flex flex-wrap gap-3">
            <Button look="secondary" small icon={faKey} onClick={() => setOpen('password')}>
                Nova senha
            </Button>
            {account.suspendedUntil ? (
                <LiftSuspension account={account} />
            ) : (
                !account.isSelf && (
                    <Button look="primary" small icon={faUserClock} onClick={() => setOpen('suspend')}>
                        Suspender
                    </Button>
                )
            )}
            {!account.isSelf && (
                <Button look="danger" small icon={faTrash} onClick={() => setOpen('remove')}>
                    Remover
                </Button>
            )}
            {open === 'password' && <NewPassword account={account} onClose={close} />}
            {open === 'suspend' && <Suspend account={account} onClose={close} />}
            {open === 'remove' && <Remove account={account} onClose={close} onSuspend={() => setOpen('suspend')} />}
        </div>
    );
}

function LiftSuspension({ account }: { account: Account }) {
    const [running, setRunning] = useState(false);

    return (
        <Button
            look="success"
            small
            icon={faUserCheck}
            loading={running}
            onClick={() =>
                router.delete(routes.suspension(account.id), {
                    preserveScroll: true,
                    onStart: () => setRunning(true),
                    onFinish: () => setRunning(false),
                })
            }
        >
            Encerrar a suspensão
        </Button>
    );
}

function NewPassword({ account, onClose }: ActionProps) {
    const form = useForm<NewPasswordForm>({ password: '' });

    return (
        <Modal title={`Nova senha para ${account.name}`} onClose={onClose}>
            <Form
                onSubmit={() =>
                    form.put(routes.newPassword(account.id), {
                        preserveScroll: true,
                        onSuccess: onClose,
                        onError: goToFirstError,
                    })
                }
            >
                <p>
                    A senha atual deixa de funcionar, e a pessoa sai de todos os aparelhos em que entrou. O site não
                    envia a nova senha, então combine com a pessoa como entregá-la.
                </p>
                <TextField
                    label="Nova senha"
                    type="password"
                    value={form.data.password}
                    error={form.errors.password}
                    hint="A senha deve ter pelo menos 8 caracteres."
                    onChange={(password) => form.setData('password', password)}
                    autoComplete="new-password"
                    required
                />
                <Buttons onClose={onClose}>
                    <Button type="submit" small loading={form.processing}>
                        Salvar a nova senha
                    </Button>
                </Buttons>
            </Form>
        </Modal>
    );
}

function Suspend({ account, onClose }: ActionProps) {
    const form = useForm<SuspendForm>({ days: '7' });

    return (
        <Modal title={`Suspender ${account.name}`} onClose={onClose}>
            <Form
                onSubmit={() =>
                    form.put(routes.suspension(account.id), {
                        preserveScroll: true,
                        onSuccess: onClose,
                        onError: goToFirstError,
                    })
                }
            >
                <p>
                    A pessoa sai do site agora e não consegue entrar até o fim da suspensão. As aulas já marcadas
                    continuam.{account.role === 'tutor' && ' O tutor não recebe novas aulas.'}
                </p>
                <TextField
                    label="Dias de suspensão"
                    type="number"
                    min={1}
                    value={form.data.days}
                    error={form.errors.days}
                    onChange={(days) => form.setData('days', days)}
                    required
                />
                <Buttons onClose={onClose}>
                    <Button type="submit" small loading={form.processing}>
                        Suspender a conta
                    </Button>
                </Buttons>
            </Form>
        </Modal>
    );
}

function Remove({ account, onClose, onSuspend }: ActionProps & { onSuspend: () => void }) {
    const form = useForm<RemoveAccountForm>({ email: '' });
    const refusal = form.errors.account;

    return (
        <Modal title={`Remover a conta de ${account.name}`} onClose={onClose}>
            {refusal ? (
                <div className="space-y-5">
                    <Alert look="error">{refusal}</Alert>
                    <Buttons onClose={onClose}>
                        <Button small icon={faUserClock} onClick={onSuspend}>
                            Suspender em vez de remover
                        </Button>
                    </Buttons>
                </div>
            ) : (
                <Form
                    onSubmit={() =>
                        form.delete(routes.removeAccount(account.id), {
                            preserveScroll: true,
                            onSuccess: onClose,
                            onError: goToFirstError,
                        })
                    }
                >
                    <Alert look="warning">Não é possível desfazer esta ação.</Alert>
                    <ul className="list-disc space-y-1 pl-5">
                        <li>O site apaga os dados pessoais da conta.</li>
                        <li>As aulas que ainda não terminaram são canceladas, com um e-mail para as duas pessoas.</li>
                        {account.role === 'student' && (
                            <li>As aulas passadas continuam no relatório de horas, sem os dados do aluno.</li>
                        )}
                    </ul>
                    <TextField
                        label={`Para confirmar, digite ${account.email}`}
                        type="email"
                        value={form.data.email}
                        error={form.errors.email}
                        onChange={(email) => form.setData('email', email)}
                        autoComplete="off"
                        required
                    />
                    <Buttons onClose={onClose}>
                        <Button type="submit" look="danger" small loading={form.processing}>
                            Remover para sempre
                        </Button>
                    </Buttons>
                </Form>
            )}
        </Modal>
    );
}

const Buttons = ({ onClose, children }: { onClose: () => void; children: ReactNode }) => (
    <div className="flex flex-wrap justify-end gap-3">
        <Button look="quiet" small onClick={onClose}>
            Voltar
        </Button>
        {children}
    </div>
);
