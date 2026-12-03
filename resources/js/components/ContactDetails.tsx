import { formatPhone } from '../education';
import type { Contact } from '../types/pages';

/** The address and the phone of a person, ready to write or call. */
export const ContactDetails = ({ person }: { person: Contact }) => (
    <>
        <a href={`mailto:${person.email}`} className="block break-all underline">
            {person.email}
        </a>
        {person.phone ? (
            <a href={`tel:+55${person.phone}`} className="underline">
                {formatPhone(person.phone)}
            </a>
        ) : (
            'Telefone não informado'
        )}
    </>
);
