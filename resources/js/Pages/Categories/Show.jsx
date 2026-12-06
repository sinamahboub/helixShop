import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import CourseCard from '../../Components/CourseCard';
import CourseCover from '../../Components/CourseCover';
import EmptyState from '../../Components/EmptyState';
import ShopLayout from '../../Layouts/ShopLayout';
import { faNumber, faPrice } from '../../lib/format';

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

/** List card (spec §7.5): horizontal on desktop, vertical on mobile. */
function ListCourseCard({ product }) {
    const { post, processing } = useForm({ product_id: product.id, quantity: 1 });

    function addToCart(event) {
        event.preventDefault();
        post('/cart');
    }

    return (
        <article className="card course-card flex flex-col gap-4 p-3 md:flex-row md:items-center md:p-4">
            <Link href={`/courses/${product.slug}`} className="w-full shrink-0 md:w-[240px]" aria-label={`مشاهده دوره ${product.title}`}>
                <CourseCover product={product} />
            </Link>
            <div className="flex min-w-0 flex-1 flex-col gap-2">
                <h3 className="line-clamp-2 text-base font-bold leading-7">
                    <Link href={`/courses/${product.slug}`}>{product.title}</Link>
                </h3>
                {product.description ? <p className="line-clamp-1 text-sm text-muted">{product.description}</p> : null}
                {product.is_new ? (
                    <div className="flex flex-wrap gap-2">
                        <span className="chip chip-new">جدید</span>
                    </div>
                ) : null}
                <div className="mt-1 flex flex-wrap items-center gap-3">
                    <p className="text-lg font-bold">{faPrice(product.price)}</p>
                    <Link href={`/courses/${product.slug}`} className="btn btn-ghost min-h-11 px-4 text-[13px]">
                        مشاهده دوره
                    </Link>
                    <button
                        type="button"
                        onClick={addToCart}
                        disabled={processing}
                        aria-busy={processing}
                        className="btn btn-primary min-h-11 px-4 text-[13px]"
                    >
                        {processing ? 'در حال افزودن…' : 'افزودن به سبد'}
                    </button>
                </div>
            </div>
        </article>
    );
}

function FilterForm({ base, filters }) {
    const hasFilter =
        filters.sort !== 'default' ||
        filters.min_price !== null ||
        filters.max_price !== null ||
        filters.q !== '';

    return (
        <div className="panel p-4">
            <h2 className="mb-4 flex items-center gap-2 text-sm font-bold">
                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 01-.659 1.591l-5.432 5.432a2.25 2.25 0 00-.659 1.591v2.927a2.25 2.25 0 01-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 00-.659-1.591L3.659 7.409A2.25 2.25 0 013 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0112 3z"
                    />
                </svg>
                فیلترها
            </h2>

            <fieldset>
                <legend className="mb-2 text-[13px] font-semibold">مرتب‌سازی</legend>
                <div className="flex flex-col gap-1">
                    {SORTS.map((sort) => (
                        <Link
                            key={sort.value}
                            href={buildHref(base, filters, { sort: sort.value })}
                            aria-current={filters.sort === sort.value ? 'true' : undefined}
                            className={`flex items-center gap-2 rounded-lg px-2 py-3 text-sm ${
                                filters.sort === sort.value ? 'font-bold text-violet-light' : 'text-muted hover:text-teal'
                            }`}
                        >
                            <span
                                aria-hidden="true"
                                className={`flex h-4 w-4 items-center justify-center rounded-full border ${
                                    filters.sort === sort.value ? 'border-violet-light' : 'border-line'
                                }`}
                            >
                                {filters.sort === sort.value ? <span className="h-2 w-2 rounded-full bg-violet-light" /> : null}
                            </span>
                            {sort.label}
                        </Link>
                    ))}
                </div>
            </fieldset>

            <form action={base} method="get" className="mt-5 border-t border-line pt-4">
                <input type="hidden" name="sort" value={filters.sort} />
                {filters.q ? <input type="hidden" name="q" value={filters.q} /> : null}
                {filters.view !== 'list' ? <input type="hidden" name="view" value={filters.view} /> : null}
                <fieldset>
                    <legend className="mb-2 text-[13px] font-semibold">محدوده قیمت (تومان)</legend>
                    <div className="flex items-center gap-2">
                        <div className="min-w-0 flex-1">
                            <label htmlFor="min_price" className="sr-only">
                                حداقل قیمت
                            </label>
                            <input
                                id="min_price"
                                name="min_price"
                                type="number"
                                inputMode="numeric"
                                autoComplete="off"
                                min="0"
                                defaultValue={filters.min_price ?? ''}
                                placeholder="حداقل"
                                className="input min-h-11 px-3 text-[13px]"
                            />
                        </div>
                        <span aria-hidden="true" className="text-muted">
                            تا
                        </span>
                        <div className="min-w-0 flex-1">
                            <label htmlFor="max_price" className="sr-only">
                                حداکثر قیمت
                            </label>
                            <input
                                id="max_price"
                                name="max_price"
                                type="number"
                                inputMode="numeric"
                                autoComplete="off"
                                min="0"
                                defaultValue={filters.max_price ?? ''}
                                placeholder="حداکثر"
                                className="input min-h-11 px-3 text-[13px]"
                            />
                        </div>
                    </div>
                    <button type="submit" className="btn btn-primary mt-3 min-h-11 w-full text-[13px]">
                        اعمال
                    </button>
                </fieldset>
            </form>

            {hasFilter ? (
                <Link href={base} className="mt-4 flex items-center gap-1 text-sm font-semibold text-danger hover:underline">
                    <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                        <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    حذف همه فیلترها
                </Link>
            ) : null}
        </div>
    );
}

export default function CategoryShow({ category, products, siblings, filters }) {
    const base = `/categories/${category.slug}`;
    const [sheetOpen, setSheetOpen] = useState(false);
    const filterButtonRef = useRef(null);

    useEffect(() => {
        if (!sheetOpen) return undefined;
        function onKeyDown(event) {
            if (event.key === 'Escape') {
                setSheetOpen(false);
                filterButtonRef.current?.focus();
            }
        }
        document.addEventListener('keydown', onKeyDown);
        return () => document.removeEventListener('keydown', onKeyDown);
    }, [sheetOpen ]);

    return (
        <ShopLayout>
            <Head title={`${category.name} — helixShop`} />
            <div className="wrap">
                <nav aria-label="بردکرامب" className="mt-6 text-sm text-muted">
                    <ol className="flex flex-wrap items-center gap-2">
                        <li>
                            <Link href="/" className="hover:text-teal">
                                خانه
                            </Link>
                        </li>
                        <li aria-hidden="true">‹</li>
                        <li>
                            <Link href="/categories" className="hover:text-teal">
                                دسته‌بندی‌ها
                            </Link>
                        </li>
                        {category.parent ? (
                            <>
                                <li aria-hidden="true">‹</li>
                                <li>
                                    <Link href={`/categories/${category.parent.slug}`} className="hover:text-teal">
                                        {category.parent.name}
                                    </Link>
                                </li>
                            </>
                        ) : null}
                        <li aria-hidden="true">‹</li>
                        <li aria-current="page" className="font-semibold text-ink">
                            {category.name}
                        </li>
                    </ol>
                </nav>

                <h1 className="mt-4 text-2xl font-extrabold sm:text-[28px]">{category.name}</h1>
                <p className="mt-2 text-sm text-muted">{faNumber(category.product_count)} دوره آموزشی</p>

                {siblings.length > 0 ? (
                    <div className="no-scrollbar mt-5 flex gap-2 overflow-x-auto pb-1" role="list" aria-label="دسته‌های هم‌سطح">
                        {siblings.map((sibling) => (
                            <Link
                                key={sibling.id}
                                role="listitem"
                                href={`/categories/${sibling.slug}`}
                                className="chip min-h-9 shrink-0 px-4 hover:border-violet hover:text-teal"
                            >
                                {sibling.name}
                            </Link>
                        ))}
                    </div>
                ) : null}

                {products.length > 1 ? (
                    <section aria-labelledby="suggested-title" className="mt-8">
                        <h2 id="suggested-title" className="mb-4 flex items-center gap-3 text-xl font-bold">
                            <span className="helix-mark" aria-hidden="true" />
                            دوره‌های پیشنهادی برای شروع {category.name}
                        </h2>
                        <div className="no-scrollbar -mx-4 flex gap-4 overflow-x-auto px-4 pb-1">
                            {products.slice(0, 8).map((product) => (
                                <div key={product.id} className="w-[280px] shrink-0 sm:w-[300px]">
                                    <CourseCard product={product} showCategory={false} />
                                </div>
                            ))}
                        </div>
                    </section>
                ) : null}

                <div className="mt-8 flex flex-wrap items-center justify-between gap-3 border-y border-line py-3">
                    <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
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
                    <div className="hidden gap-2 md:flex" role="group" aria-label="نمای فهرست">
                        <Link
                            href={buildHref(base, filters, { view: 'list' })}
                            aria-label="نمای لیست"
                            aria-current={filters.view === 'list' ? 'true' : undefined}
                            className={`flex h-11 w-11 items-center justify-center rounded-xl border ${
                                filters.view === 'list' ? 'border-violet bg-violet-dark text-white' : 'border-line text-muted hover:text-teal'
                            }`}
                        >
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </Link>
                        <Link
                            href={buildHref(base, filters, { view: 'grid' })}
                            aria-label="نمای گرید"
                            aria-current={filters.view === 'grid' ? 'true' : undefined}
                            className={`flex h-11 w-11 items-center justify-center rounded-xl border ${
                                filters.view === 'grid' ? 'border-violet bg-violet-dark text-white' : 'border-line text-muted hover:text-teal'
                            }`}
                        >
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                            </svg>
                        </Link>
                    </div>
                </div>

                <button
                    type="button"
                    ref={filterButtonRef}
                    onClick={() => setSheetOpen(true)}
                    className="btn btn-ghost mt-4 w-full lg:hidden"
                >
                    فیلترها
                </button>

                <div className="mt-6 grid gap-6 lg:grid-cols-[280px_1fr]">
                    <aside className="hidden lg:block">
                        <div className="sticky top-[100px]">
                            <FilterForm base={base} filters={filters} />
                        </div>
                    </aside>

                    <div>
                        {products.length > 0 ? (
                            filters.view === 'grid' ? (
                                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                    {products.map((product) => (
                                        <CourseCard key={product.id} product={product} />
                                    ))}
                                </div>
                            ) : (
                                <div className="flex flex-col gap-4">
                                    {products.map((product) => (
                                        <ListCourseCard key={product.id} product={product} />
                                    ))}
                                </div>
                            )
                        ) : (
                            <EmptyState title="هیچ محصولی یافت نشد" actionHref="/categories" actionLabel="مشاهده دسته‌ها" />
                        )}
                    </div>
                </div>
            </div>

            {sheetOpen ? (
                <div className="fixed inset-0 z-[70] lg:hidden" role="dialog" aria-modal="true" aria-label="فیلترها">
                    <button
                        type="button"
                        aria-label="بستن فیلترها"
                        onClick={() => {
                            setSheetOpen(false);
                            filterButtonRef.current?.focus();
                        }}
                        className="absolute inset-0 bg-black/60"
                    />
                    <div className="absolute inset-x-0 bottom-0 max-h-[85%] overflow-y-auto rounded-t-3xl bg-surface p-4 pb-[env(safe-area-inset-bottom)]">
                        <div className="mx-auto mb-4 h-1.5 w-12 rounded-full bg-line" aria-hidden="true" />
                        <FilterForm base={base} filters={filters} />
                        <button
                            type="button"
                            onClick={() => {
                                setSheetOpen(false);
                                filterButtonRef.current?.focus();
                            }}
                            className="btn btn-primary mt-4 w-full"
                        >
                            مشاهده {faNumber(products.length)} نتیجه
                        </button>
                    </div>
                </div>
            ) : null}
        </ShopLayout>
    );
}
