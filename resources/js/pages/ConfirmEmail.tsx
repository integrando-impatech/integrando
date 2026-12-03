import type { ConfirmEmailData } from '../types/pages';

export default function ConfirmEmail(data: ConfirmEmailData) {
    return <pre>{JSON.stringify(data, null, 2)}</pre>;
}
