import { Head, Link } from '@inertiajs/react';
import CourseCard from '../../Components/CourseCard';
import EmptyState from '../../Components/EmptyState';
import SectionHead from '../../Components/SectionHead';
import ShopLayout from '../../Layouts/ShopLayout';
import { faNumber } from '../../lib/format';

const SORTS = [
    { value: 'default', label: 'پیش‌فرض' },
    { value: 'newest', label: 'جدیدترین‌ها' },
    { value: 'cheapest', label: 'ارزان‌ترین' },
    { value: 'expensive', label: 'گران‌ترین' },
];

function buildHref(base, filters, overrides) {
    const params = new URLSearchParams();
    const next = { ...filters, ...overrides };
    if (next.sort && next.sort !== 'default') params.set('sort', next.sort);
    if (next.min_price !== null && next.min_price !== undefined && next.min_price !== '') params.set('min_price', next.min_price);
    if (next.max_price !== null && next.max_price !== undefined && next.max_price !== '') params.set('max_price', next.max_price);
    if (next.q) params.set('q', next.q);
    if (next.view && next.view !== 'list') params.set('view', next.view);
    const query = params.toString();
    return query ? `${base}?${query}` : base;
}

export default function CoursesIndex({ products, filters }) {
    const base = '/courses';

    return (
        <ShopLayout>
            <Head title={filters.q ? `جستجو: ${filters.q} — helixShop` : 'همه دوره‌ها — helixShop'} />
            <div className="wrap">
                <nav aria-label="بردکرامب" className="mt-6 text-sm text-muted">
                    <ol className="flex flex-wrap items-center gap-2">
                        <li>
                            <Link href="/" className="hover:text-teal">
                                خانه
                            </Link>
                        </li>
                        <li aria-hidden="true">‹</li>
                        <li aria-current="page" className="font-semibold text-ink">
                            همه دوره‌ها
                        </li>
                    </ol>
                </nav>

                <h1 className="mt-4 text-2xl font-extrabold sm:text-[28px]">
                    {filters.q ? `نتایج جستجو برای «${filters.q}»` : 'همه دوره‌ها'}
                </h1>
                <p role="status" aria-live="polite" className="mt-2 text-sm text-muted">
                    {faNumber(products.length)} دوره آموزشی
                </p>

                <div className="mt-6 flex flex-wrap items-center gap-x-4 gap-y-2 border-y border-line py-3">
                    <span className="text-sm font-semibold">ترتیب:</span>
                    {SORTS.map((sort) => (
                        <Link
                            key={sort.value}
                            href={buildHref(base, filters, { sort: sort.value })}
                            aria-current={filters.sort === sort.value ? 'true' : undefined}
                            className={`text-sm ${
                                filters.sort === sort.value ? 'font-bold text-violet-light' : 'text-muted hover:text-teal'
                            }`}
                        >
                            {sort.label}
                        </Link>
                    ))}
                </div>

                {products.length > 0 ? (
                    <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        {products.map((product) => (
                            <CourseCard key={product.id} product={product} />
                        ))}
                    </div>
                ) : (
                    <div className="mt-6">
                        <EmptyState
                            title={filters.q ? `هیچ دوره‌ای برای «${filters.q}» پیدا نشد` : 'هیچ محصولی یافت نشد'}
                            actionHref="/courses"
                            actionLabel="مشاهده همه دوره‌ها"
                        />
                    </div>
                )}
            </div>
        </ShopLayout>
    );
}
