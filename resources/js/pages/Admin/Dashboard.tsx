import type { DashboardData } from '../../types/pages';

export default function Dashboard(data: DashboardData) {
    return <pre>{JSON.stringify(data, null, 2)}</pre>;
}
