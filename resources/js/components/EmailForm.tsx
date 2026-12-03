import { faEnvelope } from '@fortawesome/free-solid-svg-icons';
import { useForm } from '@inertiajs/react';

import { goToFirstError } from '../forms';
import type { ForgotPasswordForm } from '../types/pages';
import { Button } from './Button';
import { TextField } from './Field';
import { Form } from './Form';

export function EmailForm({ action, button }: { action: string; button: string }) {
    const form = useForm<ForgotPasswordForm>({ email: '' });

    return (
        <Form onSubmit={() => form.post(action, { onSuccess: () => form.reset(), onError: goToFirstError })}>
            <TextField
                label="E-mail"
                type="email"
                value={form.data.email}
                error={form.errors.email}
                onChange={(email) => form.setData('email', email)}
                autoComplete="username"
                required
            />
            <div className="flex justify-center pt-2">
                <Button type="submit" icon={faEnvelope} loading={form.processing}>
                    {button}
                </Button>
            </div>
        </Form>
    );
}
