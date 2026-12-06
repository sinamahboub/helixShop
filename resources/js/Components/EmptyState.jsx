import { Link } from '@inertiajs/react';

/** Empty state (spec §3.1): icon + one guidance sentence + one clear CTA. */
export default function EmptyState({ title, actionHref, actionLabel }) {
    return (
        <div className="panel flex flex-col items-center gap-3 px-6 py-12 text-center">
            <svg
                aria-hidden="true"
                width="40"
                height="40"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.5"
                className="text-muted"
            >
                <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"
                />
            </svg>
            <p className="text-sm font-semibold">{title}</p>
            {actionHref ? (
                <Link href={actionHref} className="btn btn-primary">
                    {actionLabel}
                </Link>
            ) : null}
        </div>
    );
}
