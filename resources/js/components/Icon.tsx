import type { IconDefinition } from '@fortawesome/fontawesome-svg-core';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';

export type { IconDefinition };

/** An icon next to a text that says the same. Screen readers skip it. */
export function Icon({ icon, className, spin }: { icon: IconDefinition; className?: string; spin?: boolean }) {
    return <FontAwesomeIcon icon={icon} className={className} spin={spin} aria-hidden />;
}
