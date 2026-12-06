import { Link } from '@inertiajs/react';

/** Section header (spec v3 §5.4): helix mark + title + optional "view all". `actions` renders extra controls (e.g. carousel arrows) next to the link. */
export default function SectionHead({ title, href, linkLabel = 'مشاهده همه', id, actions }) {
    return (
        <div className="mb-4 flex items-center justify-between gap-4">
            <h2 id={id} className="flex items-center gap-3 text-xl font-bold sm:text-[22px]">
                <span className="helix-mark" aria-hidden="true" />
                {title}
            </h2>
            <div className="flex shrink-0 items-center gap-2">
                {href ? (
                    <Link href={href} className="inline-block shrink-0 py-1 text-sm font-bold text-teal hover:text-teal-light">
                        {linkLabel}
                    </Link>
                ) : null}
                {actions ?? null}
            </div>
        </div>
    );
}
