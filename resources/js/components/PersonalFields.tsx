import { useEffect, useState } from 'react';

import { courses, educationLevels, schoolYears, states } from '../education';
import type { AccountFields, EducationLevel } from '../types/pages';
import { Select, TextField } from './Field';

type Props = {
    values: AccountFields;
    errors: Partial<Record<keyof AccountFields, string>>;
    onChange: (values: Partial<AccountFields>) => void;
    levels: Exclude<EducationLevel, ''>[];
};

type Cities = Record<string, string[]>;

/** The list is long, so it only loads on the pages that need it. */
function useCities(state: string) {
    const [cities, setCities] = useState<Cities>();

    useEffect(() => {
        void import('../cities.json').then((module) => setCities(module.default));
    }, []);

    return cities?.[state] ?? [];
}

/** An account can have a value that the list doesn't have. It must survive the next save. */
const optionsWith = (values: string[], current: string) =>
    (current && !values.includes(current) ? [current, ...values] : values).map((value) => ({ value, label: value }));

export function PersonFields({ values, errors, onChange }: Omit<Props, 'levels'>) {
    return (
        <>
            <TextField
                label="Nome completo"
                value={values.name}
                error={errors.name}
                onChange={(name) => onChange({ name })}
                autoComplete="name"
                maxLength={300}
                required
            />
            <TextField
                label="Telefone (opcional)"
                type="tel"
                value={values.phone}
                error={errors.phone}
                onChange={(phone) => onChange({ phone })}
                autoComplete="tel-national"
                placeholder="(99) 99999-9999"
                hint="Só o tutor das suas aulas e a administração veem o telefone."
            />
        </>
    );
}

export function PlaceAndEducationFields({ values, errors, onChange, levels }: Props) {
    const cities = useCities(values.state);

    return (
        <>
            <Select
                label="Estado"
                value={values.state}
                error={errors.state}
                onChange={(state) => onChange({ state, city: '' })}
                options={Object.entries(states).map(([value, label]) => ({ value, label }))}
                empty="Selecione o estado"
                autoComplete="address-level1"
                required
            />
            <Select
                label="Município"
                value={values.city}
                error={errors.city}
                onChange={(city) => onChange({ city })}
                options={optionsWith(cities, values.city)}
                empty={values.state ? 'Selecione o município' : 'Primeiro selecione o estado'}
                disabled={!values.state}
                required
            />
            <Select
                label="Você é"
                value={values.education_level}
                error={errors.education_level}
                onChange={(level) => onChange({ education_level: level, school_year: '', course: '' })}
                options={levels.map((level) => ({ value: level, label: educationLevels[level] }))}
                empty="Selecione uma opção"
                required
            />
            {values.education_level !== '' && values.education_level !== 'high_school' && (
                <Select
                    label="Curso"
                    value={values.course}
                    error={errors.course}
                    onChange={(course) => onChange({ course })}
                    options={optionsWith(courses, values.course).map(({ value }) => ({
                        value,
                        label: value === 'Outro' ? 'Outro curso' : value,
                    }))}
                    empty="Selecione o curso"
                    required
                />
            )}
            {values.education_level !== '' && (
                <Select
                    label="Ano"
                    value={values.school_year}
                    error={errors.school_year}
                    onChange={(school_year) => onChange({ school_year })}
                    options={schoolYears(values.education_level)}
                    empty="Selecione o ano"
                    required
                />
            )}
        </>
    );
}
