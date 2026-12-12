import { t } from '@/lib/i18n';

export class HttpError extends Error {
    constructor(
        message: string,
        readonly status: number,
        readonly errors: Record<string, string[]> = {},
    ) {
        super(message);
    }

    /** The first message for each field, in the shape the forms use. */
    fieldErrors(): Record<string, string> {
        return Object.fromEntries(
            Object.entries(this.errors).map(([field, messages]) => [
                field,
                messages[0],
            ]),
        );
    }
}

function xsrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((part) => part.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.split('=')[1]) : '';
}

/** JSON request for the few calls that are not Inertia visits. */
export async function requestJson(
    method: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE',
    url: string,
    body?: unknown,
    signal?: AbortSignal,
): Promise<unknown> {
    const init: RequestInit = {
        method,
        signal,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': xsrfToken(),
        },
    };

    if (body !== undefined) {
        init.body = JSON.stringify(body);
    }

    let response: Response;

    try {
        response = await fetch(url, init);
    } catch (error) {
        if (signal?.aborted) {
            throw error;
        }

        throw new HttpError(
            t(
                'Could not reach the server. Check the connection and try again.',
            ),
            0,
        );
    }

    const data = (await response.json().catch(() => null)) as {
        message?: string;
        errors?: Record<string, string[]>;
    } | null;

    if (!response.ok) {
        if (response.status === 401 || response.status === 419) {
            throw new HttpError(
                t('Your session expired. Reload the page and sign in again.'),
                response.status,
            );
        }

        const errors = data?.errors ?? {};

        throw new HttpError(
            Object.values(errors)[0]?.[0] ??
                (data?.message
                    ? t(data.message)
                    : t('Something went wrong. Please try again.')),
            response.status,
            errors,
        );
    }

    return data;
}
