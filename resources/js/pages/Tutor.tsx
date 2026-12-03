import type { TutorData } from '../types/pages';

export default function Tutor(data: TutorData) {
    return <pre>{JSON.stringify(data, null, 2)}</pre>;
}
