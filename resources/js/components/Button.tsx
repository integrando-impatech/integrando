import { faSpinner } from '@fortawesome/free-solid-svg-icons';
import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Icon, type IconDefinition } from './Icon';

const looks = {
    primary: 'bg-computing text-neutral-800 shadow-md hover:bg-computing-dark',
    secondary: 'bg-secondary-dark text-white shadow-md hover:bg-secondary-darker',
    success: 'bg-green-700 text-white shadow-md hover:bg-green-800',
    danger: 'bg-red-700 text-white shadow-md hover:bg-red-800',
    quiet: 'border border-neutral-400 bg-white text-neutral-800 hover:bg-neutral-100',
};

type Props = {
    children: ReactNode;
    look?: keyof typeof looks;
    small?: boolean;
    icon?: IconDefinition;
} & (
    | {
          href: string;
          /** The link to the state that the page already shows. */
          current?: boolean;
          loading?: never;
          disabled?: never;
          onClick?: never;
          type?: never;
      }
    | {
          href?: never;
          current?: never;
          /** A request runs. Nobody can press the button again until it ends. */
          loading?: boolean;
          disabled?: boolean;
          onClick?: () => void;
          type?: 'button' | 'submit';
      }
);

export function Button({
    children,
    look = 'primary',
    small,
    icon,
    href,
    current,
    loading,
    disabled,
    onClick,
    type = 'button',
}: Props) {
    const className = `inline-flex cursor-pointer items-center justify-center gap-2 rounded-full text-center font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-60 ${small ? 'px-4 py-1.5 text-sm' : 'px-7 py-3'} ${looks[look]}`;
    const content = (
        <>
            {loading ? <Icon icon={faSpinner} spin /> : icon && <Icon icon={icon} />}
            {children}
        </>
    );

    return href !== undefined ? (
        <Link href={href} aria-current={current || undefined} className={className}>
            {content}
        </Link>
    ) : (
        <button
            type={type}
            onClick={onClick}
            disabled={disabled || loading}
            aria-busy={loading || undefined}
            className={className}
        >
            {content}
        </button>
    );
}
