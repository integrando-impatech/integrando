import { faUserPlus } from '@fortawesome/free-solid-svg-icons';
import { useForm } from '@inertiajs/react';

import { Button } from '../../components/Button';
import { Card } from '../../components/Card';
import { TextField } from '../../components/Field';
import { Form } from '../../components/Form';
import { SiteLayout } from '../../components/Layouts';
import { PersonFields, PlaceAndEducationFields } from '../../components/PersonalFields';
import { PageBanner } from '../../components/Titles';
import { goToFirstError } from '../../forms';
import { routes } from '../../routes';
import type { NewTutorForm } from '../../types/pages';

export default function NewTutor() {
    const form = useForm<NewTutorForm>({
        name: '',
        email: '',
        phone: '',
        state: '',
        city: '',
        education_level: '',
        school_year: '',
        course: '',
    });
    const setFields = (fields: Partial<NewTutorForm>) => form.setData((data) => ({ ...data, ...fields }));

    return (
        <SiteLayout title="Novo Tutor">
            <PageBanner title="Criar Conta de Tutor" lead="O tutor recebe um e-mail para escolher a própria senha" />
            <div className="mx-auto w-full max-w-2xl px-4 py-10">
                <Card>
                    <Form
                        onSubmit={() =>
                            form.post(routes.newTutor, { onSuccess: () => form.reset(), onError: goToFirstError })
                        }
                    >
                        <PersonFields values={form.data} errors={form.errors} onChange={setFields} />
                        <TextField
                            label="E-mail"
                            type="email"
                            value={form.data.email}
                            error={form.errors.email}
                            hint="Um endereço que termina em @gmail.com ou @impatech.edu.br."
                            onChange={(email) => form.setData('email', email)}
                            autoComplete="off"
                            required
                        />
                        <PlaceAndEducationFields
                            values={form.data}
                            errors={form.errors}
                            onChange={setFields}
                            levels={['high_school', 'undergraduate', 'postgraduate']}
                        />
                        <div className="flex flex-wrap gap-3">
                            <Button type="submit" icon={faUserPlus} loading={form.processing}>
                                Criar a conta
                            </Button>
                            <Button href={routes.accounts} look="quiet">
                                Voltar às contas
                            </Button>
                        </div>
                    </Form>
                </Card>
            </div>
        </SiteLayout>
    );
}
