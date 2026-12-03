import {
    faCircleCheck,
    faCircleExclamation,
    faCircleInfo,
    faTriangleExclamation,
    faXmark,
} from '@fortawesome/free-solid-svg-icons';
import type { ReactNode } from 'react';

import { Icon } from './Icon';

const looks = {
    success: { className: 'border-green-700 bg-[#d4edda] text-[#155724]', icon: faCircleCheck },
    error: { className: 'border-red-700 bg-[#f8d7da] text-[#721c24]', icon: faCircleExclamation },
    warning: { className: 'border-computing-dark bg-[#fff3cd] text-[#664d03]', icon: faTriangleExclamation },
    info: { className: 'border-sky-700 bg-[#e3f4fd] text-[#0b4461]', icon: faCircleInfo },
};

export function Alert({
    look,
    children,
    onClose,
}: {
    look: keyof typeof looks;
    children: ReactNode;
    onClose?: () => void;
}) {
    return (
        <div className={`flex items-start gap-3 rounded-lg border-l-4 px-4 py-3 ${looks[look].className}`}>
            <Icon icon={looks[look].icon} className="mt-1" />
            <div className="min-w-0 flex-1">{children}</div>
            {onClose && (
                <button type="button" onClick={onClose} aria-label="Fechar a mensagem" className="cursor-pointer px-1">
                    <Icon icon={faXmark} />
                </button>
            )}
        </div>
    );
}
