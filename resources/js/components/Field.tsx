import { faCircleExclamation, faEye, faEyeSlash } from '@fortawesome/free-solid-svg-icons';
import { type ComponentProps, type ReactNode, useId, useState } from 'react';

import { Icon } from './Icon';

type FieldProps = {
    label: string;
    error?: string;
    hint?: ReactNode;
};

const inputLook =
    'w-full rounded-lg border bg-white px-4 py-2.5 text-neutral-800 disabled:cursor-not-allowed disabled:bg-neutral-100 disabled:text-neutral-600 [&[readonly]]:bg-neutral-100';

const borderOf = (error?: string) => (error ? 'border-red-700' : 'border-neutral-400');

/** Connects a control with its label, hint and error message for screen readers. */
function useField({ error, hint }: Pick<FieldProps, 'error' | 'hint'>) {
    const id = useId();
    const describedBy = [hint && `${id}-hint`, error && `${id}-error`].filter(Boolean).join(' ');

    return { id, 'aria-invalid': error ? true : undefined, 'aria-describedby': describedBy || undefined };
}

function Messages({ id, error, hint }: { id: string; error?: string; hint?: ReactNode }) {
    return (
        <>
            {hint && (
                <p id={`${id}-hint`} className="mt-1 text-sm text-neutral-600">
                    {hint}
                </p>
            )}
            {error && (
                <p id={`${id}-error`} className="mt-1 text-sm font-medium text-red-700">
                    <Icon icon={faCircleExclamation} /> {error}
                </p>
            )}
        </>
    );
}

function Label({ id, children }: { id: string; children: string }) {
    return (
        <label htmlFor={id} className="mb-1 block font-medium text-secondary-dark">
            {children}
        </label>
    );
}

type TextFieldProps = FieldProps &
    Omit<ComponentProps<'input'>, 'onChange' | 'value'> & { value: string; onChange?: (value: string) => void };

export function TextField({ label, error, hint, type = 'text', value, onChange, ...input }: TextFieldProps) {
    const field = useField({ error, hint });
    const [visible, setVisible] = useState(false);
    const isPassword = type === 'password';

    return (
        <div>
            <Label id={field.id}>{label}</Label>
            <div className="relative">
                <input
                    {...input}
                    {...field}
                    type={isPassword && visible ? 'text' : type}
                    value={value}
                    onChange={(event) => onChange?.(event.target.value)}
                    className={`${inputLook} ${borderOf(error)} ${isPassword ? 'pr-12' : ''}`}
                />
                {isPassword && (
                    <button
                        type="button"
                        onClick={() => setVisible(!visible)}
                        aria-label={visible ? 'Ocultar a senha' : 'Mostrar a senha'}
                        className="absolute inset-y-0 right-0 w-12 cursor-pointer text-secondary-dark"
                    >
                        <Icon icon={visible ? faEyeSlash : faEye} />
                    </button>
                )}
            </div>
            <Messages id={field.id} error={error} hint={hint} />
        </div>
    );
}

type TextAreaProps = FieldProps & {
    value: string;
    onChange: (value: string) => void;
    maxLength: number;
    required?: boolean;
    placeholder?: string;
};

export function TextArea({ label, error, hint, value, onChange, maxLength, ...input }: TextAreaProps) {
    const fullHint = (
        <>
            {hint} {value.length} de {maxLength} caracteres.
        </>
    );
    const field = useField({ error, hint: fullHint });

    return (
        <div>
            <Label id={field.id}>{label}</Label>
            <textarea
                {...input}
                {...field}
                rows={4}
                maxLength={maxLength}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                className={`${inputLook} ${borderOf(error)}`}
            />
            <Messages id={field.id} error={error} hint={fullHint} />
        </div>
    );
}

type Option<Value extends string | number> = { value: Value; label: string };

type SelectProps<Value extends string | number> = FieldProps & {
    value: Value | '' | null;
    onChange: (value: Value | '') => void;
    options: Option<Value>[];
    /** The text of the empty option. */
    empty: string;
    required?: boolean;
    disabled?: boolean;
    autoComplete?: string;
};

export function Select<Value extends string | number>({
    label,
    error,
    hint,
    value,
    onChange,
    options,
    empty,
    ...select
}: SelectProps<Value>) {
    const field = useField({ error, hint });

    return (
        <div>
            <Label id={field.id}>{label}</Label>
            <select
                {...select}
                {...field}
                value={value ?? ''}
                onChange={(event) =>
                    onChange(options.find((option) => String(option.value) === event.target.value)?.value ?? '')
                }
                className={`${inputLook} ${borderOf(error)}`}
            >
                <option value="">{empty}</option>
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
            <Messages id={field.id} error={error} hint={hint} />
        </div>
    );
}

type CheckboxProps = {
    label: ReactNode;
    error?: string;
    checked: boolean;
    onChange: (checked: boolean) => void;
    disabled?: boolean;
    required?: boolean;
};

export function Checkbox({ label, error, checked, onChange, disabled, required }: CheckboxProps) {
    const field = useField({ error });

    return (
        <div>
            <label className={`inline-flex items-start gap-2 ${disabled ? 'text-neutral-500' : 'cursor-pointer'}`}>
                <input
                    {...field}
                    type="checkbox"
                    checked={checked}
                    disabled={disabled}
                    required={required}
                    onChange={(event) => onChange(event.target.checked)}
                    className="mt-1 size-4 shrink-0 accent-secondary-dark"
                />
                <span>{label}</span>
            </label>
            <Messages id={field.id} error={error} />
        </div>
    );
}

/** A group of fields with one name, such as a list of checkboxes. */
export function FieldGroup({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
    const id = useId();

    return (
        <fieldset
            aria-describedby={error ? `${id}-error` : undefined}
            aria-invalid={error ? true : undefined}
            tabIndex={error ? -1 : undefined}
        >
            <legend className="mb-2 font-medium text-secondary-dark">{label}</legend>
            {children}
            <Messages id={id} error={error} />
        </fieldset>
    );
}

/** A small box that a person presses to choose it, such as a time. */
export function Choice({
    type,
    name,
    label,
    checked,
    onChange,
    disabled,
}: {
    type: 'radio' | 'checkbox';
    name: string;
    label: string;
    checked: boolean;
    onChange: (checked: boolean) => void;
    disabled?: boolean;
}) {
    return (
        <label
            className={`flex items-center gap-2 rounded-lg border px-3 py-2.5 has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-sky-700 ${
                disabled
                    ? 'border-neutral-200 bg-neutral-100 text-neutral-600'
                    : checked
                      ? 'cursor-pointer border-secondary-darker bg-primary/40 font-semibold'
                      : 'cursor-pointer border-neutral-300 bg-white hover:border-secondary-darker'
            }`}
        >
            <input
                type={type}
                name={name}
                checked={checked}
                disabled={disabled}
                onChange={(event) => onChange(event.target.checked)}
                className="size-4 shrink-0 accent-secondary-darker outline-none"
            />
            {label}
        </label>
    );
}
