import type { FlashedData, Role } from '../resources/js/types/pages';

/** One state of a page. An example that doesn't match the types of the page fails `npm run types`. */
export type Example<Data, Form> = {
    /** What the server would send. It can depend on the query of the address. */
    data: Data | ((query: URLSearchParams) => Data);
    message?: FlashedData['message'];
    /** The answer to every form. Without errors, the preview answers that it saved nothing. */
    errors?: Partial<Record<keyof Form, string>>;
    /**
     * The names of the buttons and the choices that the preview presses, in this order. A form shows errors only
     * after someone sends it.
     */
    press?: string[];
};

export type PreviewPage<Data = object, Form = Record<string, string>> = {
    title: string;
    /** The file in resources/js/pages. */
    component: string;
    /** The address on the real site. */
    path: string;
    role: Role | null;
    examples: Record<string, Example<Data, Form>>;
};

export const page = <Data extends object, Form extends object = Record<string, never>>(
    definition: PreviewPage<Data, Form>,
) => definition as unknown as PreviewPage;
