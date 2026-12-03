import type { MyDataData } from '../types/pages';

export default function MyData(data: MyDataData) {
    return <pre>{JSON.stringify(data, null, 2)}</pre>;
}
