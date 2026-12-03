import type { ReactNode } from 'react';

/**
 * A form whose messages come from the server and appear beside the fields. The browser would show
 * only one at a time, in its own language.
 */
export function Form({ onSubmit, children }: { onSubmit: () => void; children: ReactNode }) {
    return (
        <form
            noValidate
            onSubmit={(event) => {
                event.preventDefault();
                onSubmit();
            }}
            className="space-y-5"
        >
            {children}
        </form>
    );
}
