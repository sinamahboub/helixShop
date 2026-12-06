import { Link } from '@inertiajs/react';
import { faNumber } from '../lib/format';

/** Category tile (spec v3 §5.3): a link, never a clickable div. */
export default function CategoryTile({ category }) {
    return (
        <Link
            href={`/categories/${category.slug}`}
            className="panel flex flex-col items-center gap-2 px-2 py-5 text-center transition-colors hover:border-violet"
        >
            <svg
                aria-hidden="true"
                width="32"
                height="32"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.5"
                className="text-teal"
            >
                <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"
                />
                <path strokeLinecap="round" strokeLinejoin="round" d="M6 6h.008v.008H6V6z" />
            </svg>
            <span className="text-sm font-semibold">{category.name}</span>
            <span className="text-xs text-muted">{faNumber(category.product_count)} دوره آموزشی</span>
        </Link>
    );
}
