import type { Education, EducationLevel, SchoolYear } from './types/pages';

/* The choices of the forms about a person, and the texts that show them. */

export const states = {
    AC: 'Acre',
    AL: 'Alagoas',
    AP: 'Amapá',
    AM: 'Amazonas',
    BA: 'Bahia',
    CE: 'Ceará',
    DF: 'Distrito Federal',
    ES: 'Espírito Santo',
    GO: 'Goiás',
    MA: 'Maranhão',
    MT: 'Mato Grosso',
    MS: 'Mato Grosso do Sul',
    MG: 'Minas Gerais',
    PA: 'Pará',
    PB: 'Paraíba',
    PR: 'Paraná',
    PE: 'Pernambuco',
    PI: 'Piauí',
    RJ: 'Rio de Janeiro',
    RN: 'Rio Grande do Norte',
    RS: 'Rio Grande do Sul',
    RO: 'Rondônia',
    RR: 'Roraima',
    SC: 'Santa Catarina',
    SP: 'São Paulo',
    SE: 'Sergipe',
    TO: 'Tocantins',
};

export const educationLevels: Record<Exclude<EducationLevel, ''>, string> = {
    high_school: 'Ensino Médio',
    undergraduate: 'Graduação',
    postgraduate: 'Pós-Graduação',
};

const highSchoolYears: SchoolYear[] = ['1º', '2º', '3º', '4º'];

export const schoolYears = (level: EducationLevel) =>
    (level === 'high_school' ? highSchoolYears : [...highSchoolYears, '5º' as const]).map((year) => ({
        value: year,
        label: year === '5º' ? '5º ano ou mais' : `${year} ano`,
    }));

export const courses = [
    'Astronomia',
    'Biologia',
    'Ciência da Computação',
    'Ciência de Dados',
    'Engenharia Civil',
    'Engenharia Elétrica',
    'Engenharia Mecânica',
    'Engenharia de Produção',
    'Engenharia Química',
    'Estatística',
    'Física',
    'Geologia',
    'Matemática',
    'Meteorologia',
    'Oceanografia',
    'Química',
    'Outro',
];

/** Graduação, Física, 2º ano */
export const formatEducation = ({ educationLevel, course, schoolYear }: Education) =>
    [
        educationLevel && educationLevels[educationLevel],
        course === 'Outro' ? 'outro curso' : course,
        schoolYear && `${schoolYear} ano`,
    ]
        .filter(Boolean)
        .join(', ') || 'Não informada';

/** (21) 99999-9999 */
export const formatPhone = (phone: string) => phone.replace(/^(\d{2})(\d{4,5})(\d{4})$/, '($1) $2-$3');
