import {
    faBars,
    faCalendarDays,
    faCircleUser,
    faClock,
    faGraduationCap,
    faHourglassHalf,
    faHouse,
    faRightFromBracket,
    faRightToBracket,
    faUserGear,
    faUsers,
    faXmark,
} from '@fortawesome/free-solid-svg-icons';
import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';

import logo from '../../images/logo.svg';
import { routes } from '../routes';
import type { Role } from '../types/pages';
import { Icon, type IconDefinition } from './Icon';

type Item = { label: string; href: string; icon: IconDefinition };

const home: Item = { label: 'Início', href: routes.home, icon: faHouse };
const timeline: Item = { label: 'Linha do Tempo', href: routes.timeline, icon: faHourglassHalf };
const myData: Item = { label: 'Meus Dados', href: routes.myData, icon: faUserGear };
const lessonRequests: Item = { label: 'Pedidos de Aulas', href: routes.lessonRequests, icon: faUsers };

const items: Record<Role | 'visitor', Item[]> = {
    visitor: [home, timeline, { label: 'Login', href: routes.login, icon: faRightToBracket }],
    student: [home, timeline, { label: 'Painel', href: routes.student, icon: faGraduationCap }, myData],
    tutor: [home, { label: 'Painel', href: routes.tutor, icon: faGraduationCap }, lessonRequests, myData],
    admin: [
        home,
        { label: 'Painel', href: routes.admin, icon: faGraduationCap },
        { label: 'Aulas', href: routes.lessons, icon: faCalendarDays },
        { label: 'Contas', href: routes.accounts, icon: faUsers },
        { label: 'Horas', href: routes.hoursReport, icon: faClock },
        lessonRequests,
        myData,
    ],
};

// The items of an admin fill the whole width, so a small computer shows them without the icons.
const itemLook =
    'rounded-lg px-3 py-2 font-medium whitespace-nowrap text-neutral-700 lg:px-2 lg:max-xl:[&_svg]:hidden!';

export function NavigationBar() {
    const { url, props } = usePage();
    const [open, setOpen] = useState(false);
    const user = props.auth.user;
    const currentPath = url.split('?')[0];

    return (
        <header className="sticky top-0 z-20 bg-white shadow-sm">
            <nav
                aria-label="Principal"
                className="mx-auto flex max-w-7xl flex-wrap items-center justify-between px-4 py-2 lg:flex-nowrap"
            >
                <Link href={routes.home} className="shrink-0">
                    <img src={logo} alt="Integrando" width={188} height={32} className="my-2 h-8 w-auto" />
                </Link>
                <button
                    type="button"
                    onClick={() => setOpen(!open)}
                    aria-expanded={open}
                    aria-controls="menu"
                    className="cursor-pointer rounded-lg border border-neutral-300 px-3 py-2 lg:hidden"
                >
                    <Icon icon={open ? faXmark : faBars} /> Menu
                </button>
                <ul
                    id="menu"
                    className={`${open ? 'flex' : 'hidden'} w-full flex-col gap-1 py-2 lg:flex lg:w-auto lg:flex-row lg:items-center`}
                >
                    {items[user?.role ?? 'visitor'].map((item) => (
                        <li key={item.href}>
                            <Link
                                href={item.href}
                                aria-current={currentPath === item.href ? 'page' : undefined}
                                className={`block ${itemLook} hover:bg-neutral-100 aria-[current]:bg-neutral-100 aria-[current]:text-neutral-900`}
                            >
                                <Icon icon={item.icon} /> {item.label}
                            </Link>
                        </li>
                    ))}
                    {user ? (
                        <li className="flex flex-col border-neutral-300 lg:ml-2 lg:flex-row lg:items-center lg:border-l lg:pl-2">
                            <span className={itemLook}>
                                <Icon icon={faCircleUser} /> Olá, {user.firstName}
                            </span>
                            <Link
                                href={routes.logout}
                                method="post"
                                as="button"
                                className={`cursor-pointer text-left ${itemLook} hover:bg-neutral-100`}
                            >
                                <Icon icon={faRightFromBracket} /> Sair
                            </Link>
                        </li>
                    ) : (
                        <li className="border-neutral-300 lg:ml-2 lg:border-l lg:pl-4">
                            <Link
                                href={routes.signUp}
                                className="inline-block rounded-full bg-neutral-800 px-4 py-1.5 font-medium text-white hover:bg-neutral-700"
                            >
                                Cadastro
                            </Link>
                        </li>
                    )}
                </ul>
            </nav>
        </header>
    );
}
