import { TextField } from './Field';

type Fields = { password: string; password_confirmation: string };

export function NewPasswordFields({
    values,
    errors,
    onChange,
}: {
    values: Fields;
    errors: Partial<Record<keyof Fields, string>>;
    onChange: (field: keyof Fields, password: string) => void;
}) {
    return (
        <>
            <TextField
                label="Nova senha"
                type="password"
                value={values.password}
                error={errors.password}
                hint="A senha deve ter pelo menos 8 caracteres."
                onChange={(password) => onChange('password', password)}
                autoComplete="new-password"
                required
            />
            <TextField
                label="Repita a nova senha"
                type="password"
                value={values.password_confirmation}
                error={errors.password_confirmation}
                onChange={(password) => onChange('password_confirmation', password)}
                autoComplete="new-password"
                required
            />
        </>
    );
}
