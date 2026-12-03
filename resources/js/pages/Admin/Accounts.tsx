import type { AccountsData } from '../../types/pages';

export default function Accounts(data: AccountsData) {
    return <pre>{JSON.stringify(data, null, 2)}</pre>;
}
