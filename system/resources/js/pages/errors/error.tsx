import { Head, Link, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { home, login } from '@/routes';

type ErrorStatus = 403 | 404 | 413 | 429 | 500 | 503;

type ErrorPageProps = {
    status: ErrorStatus;
    /** Reason from the server, e.g. "September 2026 is closed..." (403, 413). */
    message: string | null;
};

const TEXT: Record<ErrorStatus, { title: string; body: string }> = {
    403: {
        title: 'Not allowed',
        body: "Your account doesn't have access to this page or action. If you think it should, ask the Admin.",
    },
    404: {
        title: 'Page not found',
        body: 'This page does not exist, or the record was moved to Trash. Check the address, or go back to your home page.',
    },
    413: {
        title: 'File too large',
        body: 'Nothing was saved from this last step. Choose a smaller file and try again.',
    },
    429: {
        title: 'Too many requests',
        body: 'Please wait a minute, then try again. Nothing was lost.',
    },
    500: {
        title: 'Something went wrong',
        body: 'The system ran into a problem and could not finish. Nothing was saved from this last step. Please try again, and tell the Admin if it keeps happening.',
    },
    503: {
        title: 'Under maintenance',
        body: 'The system is being updated. Please try again in a few minutes.',
    },
};

/**
 * Friendly 403, 404, 413, 429, 500 and 503 page (bootstrap/app.php renders it).
 * A page of its own for everyone, signed in or not: no menu and no top bar,
 * only the big error number, what happened and the way out, in the light or
 * dark theme the person chose.
 */
export default function ErrorPage({ status, message }: ErrorPageProps) {
    const props = usePage().props;
    // Shared props can be missing if the error happened very early.
    const user = (props.auth as typeof props.auth | undefined)?.user ?? null;
    const hospital =
        (props.hospital as typeof props.hospital | undefined)?.name ?? '';
    const name = (props.name as string | undefined) ?? '';
    const text = TEXT[status] ?? TEXT[500];

    return (
        <div className="grid min-h-svh place-items-center bg-page px-4 py-10 text-foreground">
            <Head title={text.title} />
            <main
                aria-labelledby="error-title"
                className="flex w-full max-w-xl flex-col items-center text-center"
            >
                {(hospital || name) && (
                    <p className="text-sm text-muted-foreground">
                        {hospital}
                        {hospital && name ? ' · ' : ''}
                        {name}
                    </p>
                )}
                <p
                    aria-hidden="true"
                    className="mt-6 text-[6.5rem] leading-none font-bold tracking-tight text-primary tabular-nums sm:text-[9rem]"
                >
                    {status}
                </p>
                <p className="sr-only">Error {status}</p>
                <h1
                    id="error-title"
                    className="mt-4 text-2xl font-semibold text-balance sm:text-3xl"
                >
                    {text.title}
                </h1>
                {message && (
                    <p className="mt-4 rounded-md bg-bad-soft px-3 py-2 text-sm text-bad">
                        {message}
                    </p>
                )}
                <p className="mt-3 max-w-md text-pretty text-muted-foreground">
                    {text.body}
                </p>
                <div className="mt-8 flex flex-wrap justify-center gap-2">
                    {user ? (
                        <Button asChild>
                            <Link href={home()}>Go to my home page</Link>
                        </Button>
                    ) : (
                        <Button asChild>
                            <Link href={login()}>Go to login</Link>
                        </Button>
                    )}
                    <Button
                        variant="outline"
                        onClick={() => window.history.back()}
                    >
                        Go back
                    </Button>
                </div>
            </main>
        </div>
    );
}
