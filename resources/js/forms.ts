/**
 * Moves to the first field with a problem, also when it is above or below the screen. The fields
 * receive their messages after this call, so it waits for them.
 */
export const goToFirstError = () =>
    void setTimeout(() => document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus());

/** Reads the error of a field or of its first invalid item, such as "topic_ids.0". */
export const errorFor = (errors: Record<string, string | undefined>, field: string) =>
    errors[field] ?? Object.entries(errors).find(([key]) => key.startsWith(`${field}.`))?.[1];
