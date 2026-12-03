import type { HoursReportData } from '../../types/pages';

export default function HoursReport(data: HoursReportData) {
    return <pre>{JSON.stringify(data, null, 2)}</pre>;
}
