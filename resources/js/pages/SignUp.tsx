import type { SignUpData } from '../types/pages';

export default function SignUp(data: SignUpData) {
    return <pre>{JSON.stringify(data, null, 2)}</pre>;
}
