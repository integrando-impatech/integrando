import { faXmark } from '@fortawesome/free-solid-svg-icons';
import { type ReactNode, useId, useLayoutEffect, useRef } from 'react';

import { Icon } from './Icon';

/** The browser keeps the focus inside an open dialog, closes it with Escape and returns the focus. */
export function Modal({ title, onClose, children }: { title: string; onClose: () => void; children: ReactNode }) {
    const dialog = useRef<HTMLDialogElement>(null);
    const titleId = useId();

    // The browser only returns the focus when the dialog closes before React removes it.
    useLayoutEffect(() => {
        const element = dialog.current;
        element?.showModal();

        return () => element?.close();
    }, []);

    return (
        <dialog
            ref={dialog}
            aria-labelledby={titleId}
            onCancel={(event) => {
                event.preventDefault();
                onClose();
            }}
            className="m-auto w-[calc(100%-2rem)] max-w-xl rounded-xl p-6 text-neutral-800 shadow-xl backdrop:bg-black/50"
        >
            <div className="mb-4 flex items-start justify-between gap-4">
                <h2 id={titleId} className="text-xl font-semibold text-secondary-dark">
                    {title}
                </h2>
                <button type="button" onClick={onClose} aria-label="Fechar" className="cursor-pointer px-2 text-xl">
                    <Icon icon={faXmark} />
                </button>
            </div>
            {children}
        </dialog>
    );
}
