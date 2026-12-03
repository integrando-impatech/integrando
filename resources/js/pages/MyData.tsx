import { faBook, faChalkboardUser, faFloppyDisk, faKey, faUser } from '@fortawesome/free-solid-svg-icons';
import { useForm, usePage } from '@inertiajs/react';

import { Button } from '../components/Button';
import { Card, NumberCard } from '../components/Card';
import { TextField } from '../components/Field';
import { Form } from '../components/Form';
import { SiteLayout } from '../components/Layouts';
import { PersonFields, PlaceAndEducationFields } from '../components/PersonalFields';
import { PageBanner } from '../components/Titles';
import { formatPhone } from '../education';
import { goToFirstError } from '../forms';
import { routes } from '../routes';
import type { MyDataData, MyDataForm, PasswordForm } from '../types/pages';

export default function MyData({ account, lessonNumbers }: MyDataData) {
    return (
        <SiteLayout title="Meus Dados">
            <PageBanner title="Minhas Informações" lead="Veja e corrija os dados da sua conta" />
            <div className="mx-auto w-full max-w-6xl space-y-8 px-4 py-10">
                {lessonNumbers && (
                    <div className="grid gap-4 sm:grid-cols-2">
                        <NumberCard number={lessonNumbers.lessons} label="Aulas realizadas" icon={faChalkboardUser} />
                        <NumberCard number={lessonNumbers.subjects} label="Matérias estudadas" icon={faBook} />
                    </div>
                )}
                <div className="grid items-start gap-8 lg:grid-cols-[3fr_2fr]">
                    <Card title="Dados pessoais" icon={faUser}>
                        <DataForm account={account} />
                    </Card>
                    <Card title="Alterar a senha" icon={faKey}>
                        <NewPasswordForm />
                    </Card>
                </div>
            </div>
        </SiteLayout>
    );
}

function DataForm({ account }: Pick<MyDataData, 'account'>) {
    const role = usePage().props.auth.user?.role;
    const isAdmin = role === 'admin';
    const form = useForm<MyDataForm>({
        name: account.name,
        phone: formatPhone(account.phone ?? ''),
        state: account.state,
        city: account.city,
        education_level: account.educationLevel,
        school_year: account.schoolYear,
        course: account.course ?? '',
    });
    const setFields = (fields: Partial<MyDataForm>) => form.setData((data) => ({ ...data, ...fields }));

    return (
        <Form onSubmit={() => form.put(routes.myData, { preserveScroll: true, onError: goToFirstError })}>
            <PersonFields values={form.data} errors={form.errors} onChange={setFields} />
            <TextField
                label="E-mail"
                type="email"
                value={account.email}
                hint="O e-mail da conta não pode ser alterado."
                readOnly
            />
            {!isAdmin && (
                <PlaceAndEducationFields
                    values={form.data}
                    errors={form.errors}
                    onChange={setFields}
                    levels={
                        role === 'student'
                            ? ['high_school', 'undergraduate']
                            : ['high_school', 'undergraduate', 'postgraduate']
                    }
                />
            )}
            <Button type="submit" icon={faFloppyDisk} loading={form.processing}>
                Salvar os dados
            </Button>
        </Form>
    );
}

function NewPasswordForm() {
    const form = useForm<PasswordForm>({ current_password: '', password: '', password_confirmation: '' });

    function save() {
        form.put(routes.myPassword, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
            onError: goToFirstError,
        });
    }

    return (
        <Form onSubmit={save}>
            <TextField
                label="Senha atual"
                type="password"
                value={form.data.current_password}
                error={form.errors.current_password}
                onChange={(password) => form.setData('current_password', password)}
                autoComplete="current-password"
                required
            />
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
            <TextField
                label="Repita a nova senha"
                type="password"
                value={form.data.password_confirmation}
                error={form.errors.password_confirmation}
                onChange={(password) => form.setData('password_confirmation', password)}
                autoComplete="new-password"
                required
            />
            <Button type="submit" icon={faFloppyDisk} loading={form.processing}>
                Alterar a senha
            </Button>
        </Form>
    );
}
