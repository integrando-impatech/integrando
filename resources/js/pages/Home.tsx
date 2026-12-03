import type { HomeData } from '../types/pages';

export default function Home({ studentCount }: HomeData) {
    return <p>{studentCount} alunos cadastrados</p>;
}
