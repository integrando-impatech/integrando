import type { TutorDetailsData } from '../../types/pages';

export default function TutorDetails(data: TutorDetailsData) {
    return <pre>{JSON.stringify(data, null, 2)}</pre>;
}
