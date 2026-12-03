import type { StudentData } from '../types/pages';

export default function Student(data: StudentData) {
    return <pre>{JSON.stringify(data, null, 2)}</pre>;
}
