/**
 * Moves to the first field with a problem, also when it is above or below the screen. The fields
 * receive their messages after this call, so it waits for them.
 */
export const goToFirstError = () =>
    void setTimeout(() => document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus());
