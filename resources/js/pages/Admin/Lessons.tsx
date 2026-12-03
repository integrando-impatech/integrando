import type { LessonsData } from '../../types/pages';

export default function Lessons(data: LessonsData) {
    return <pre>{JSON.stringify(data, null, 2)}</pre>;
}
