import { Head, Link, usePage } from '@inertiajs/react';
import { type ReactNode, useState } from 'react';

import smallEntrance from '../../images/entrance-640.webp';
import entrance from '../../images/entrance.webp';
import logo from '../../images/logo.svg';
import { routes } from '../routes';
import { Alert } from './Alert';
import { Footer } from './Footer';
import { Icon, type IconDefinition } from './Icon';
import { NavigationBar } from './NavigationBar';

/** The message after an action. It stays until the person closes it or opens another page. */
function Message() {
    const { message } = usePage().flash;
    const [closed, setClosed] = useState<typeof message>();

    return (
        <div aria-live="polite" className="fixed inset-x-4 top-20 z-30 mx-auto max-w-xl shadow-xl">
            {message && message !== closed && (
                <Alert look={message.type} onClose={() => setClosed(message)}>
                    {message.text}
                </Alert>
            )}
        </div>
    );
}

/** A page with the navigation bar and the footer. */
export function SiteLayout({ title, children }: { title: string; children: ReactNode }) {
    return (
        <>
            <Head title={title} />
            <NavigationBar />
            <Message />
            <main className="flex min-h-[70vh] flex-col">{children}</main>
            <Footer />
        </>
    );
}

/** The card over a photo in which people log in and sign up. */
export function AccountLayout({ title, icon, children }: { title: string; icon: IconDefinition; children: ReactNode }) {
    return (
        <main className="relative flex min-h-screen items-center justify-center px-4 py-8">
            <Head title={title} />
            <Message />
            <img
                src={entrance}
                srcSet={`${smallEntrance} 640w, ${entrance} 1600w`}
                sizes="100vw"
                alt=""
                className="fixed inset-0 -z-10 size-full object-cover"
            />
            <div className="fixed inset-0 -z-10 bg-linear-to-b from-primary/90 to-secondary/90" />
            <div className="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl sm:p-10">
                <Link href={routes.home} className="mx-auto block w-fit">
                    <img src={logo} alt="Integrando" width={258} height={44} className="h-11 w-auto" />
                </Link>
                <h1 className="mt-8 mb-6 text-center text-3xl font-bold text-balance text-neutral-800">
                    <Icon icon={icon} className="mr-2 text-computing" />
                    {title}
                </h1>
                {children}
            </div>
        </main>
    );
}
