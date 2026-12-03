import type { LessonRequestsData } from '../types/pages';

export default function LessonRequests(data: LessonRequestsData) {
    return <pre>{JSON.stringify(data, null, 2)}</pre>;
}
