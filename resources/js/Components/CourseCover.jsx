export default function CourseCover({ product, className = '' }) {
    if (product.image) {
        return (
            <img
                src={product.image}
                alt={product.title}
                width={640}
                height={360}
                loading="lazy"
                className={`aspect-video w-full rounded-xl object-cover ${className}`}
            />
        );
    }

    // Decorative placeholder: no alt, hidden from assistive tech (spec §3.1).
    return (
        <div
            aria-hidden="true"
            className={`flex aspect-video w-full flex-col items-center justify-center gap-2 rounded-xl bg-surface-2 text-muted ${className}`}
        >
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5">
                <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"
                />
            </svg>
            <span className="max-w-full truncate px-4 text-sm font-semibold">{product.title}</span>
        </div>
    );
}
