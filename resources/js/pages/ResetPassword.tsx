import type { ResetPasswordData } from '../types/pages';

export default function ResetPassword(data: ResetPasswordData) {
    return <pre>{JSON.stringify(data, null, 2)}</pre>;
}
