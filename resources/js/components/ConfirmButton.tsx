import { router } from '@inertiajs/react';
import { type ReactNode, useState } from 'react';

import { Button } from './Button';
import type { IconDefinition } from './Icon';
import { Modal } from './Modal';

/** A button that asks before it removes or cancels something. */
export function ConfirmButton({
    label,
    icon,
    title,
    children,
    confirm,
    action,
}: {
    label: string;
    icon: IconDefinition;
    title: string;
    children: ReactNode;
    confirm: string;
    /** The address that receives the DELETE request. */
    action: string;
}) {
    const [open, setOpen] = useState(false);
    const [running, setRunning] = useState(false);

    const run = () =>
        router.delete(action, {
            preserveScroll: true,
            onStart: () => setRunning(true),
            onSuccess: () => setOpen(false),
            onFinish: () => setRunning(false),
        });

    return (
        <>
            <Button look="danger" small icon={icon} onClick={() => setOpen(true)}>
                {label}
            </Button>
            {open && (
                <Modal title={title} onClose={() => setOpen(false)}>
                    <div className="space-y-3">{children}</div>
                    <div className="mt-6 flex flex-wrap justify-end gap-3">
                        <Button look="quiet" small onClick={() => setOpen(false)}>
                            Voltar
                        </Button>
                        <Button look="danger" small loading={running} onClick={run}>
                            {confirm}
                        </Button>
                    </div>
                </Modal>
            )}
        </>
    );
}
