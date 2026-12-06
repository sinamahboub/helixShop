import { Head, Link, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import CategoryTile from '../Components/CategoryTile';
import CourseCard from '../Components/CourseCard';
import CourseCover from '../Components/CourseCover';
import EmptyState from '../Components/EmptyState';
import SectionHead from '../Components/SectionHead';
import ShopLayout from '../Layouts/ShopLayout';
import { faPrice } from '../lib/format';

/**
 * Home page (spec v3 §5): featured-course hero spotlight, category
 * tiles, one carousel row per category that has products, a segmented
 * bestsellers/newest section, and the customer's own courses.
 * Every section renders only when it has real data; a section without
 * data is hidden, never filled with fake data. No backend logic is
 * touched here: all props already come from HomeController.
 */
function FeaturedHero({ product }) {
    const { post, processing } = useForm({ product_id: product.id, quantity: 1 });

    function addToCart(event) {
        event.preventDefault();
        post('/cart');
    }

    return (
        <section aria-labelledby="featured-title" className="mt-6 sm:mt-8">
            <div className="grid items-center gap-6 lg:grid-cols-2 lg:gap-10">
                <div className="order-2 lg:order-1">
                    {product.category ? (
                        <Link
                            href={`/categories/${product.category.slug}`}
                            className="inline-block py-1 text-xs font-semibold text-teal hover:text-teal-light"
                        >
                            {product.category.name}
                        </Link>
                    ) : null}
                    <h1
                        id="featured-title"
                        className="mt-2 text-balance text-2xl font-extrabold leading-9 sm:text-3xl sm:leading-[3.25rem]"
                    >
                        {product.title}
                    </h1>
                    {product.description ? (
                        <p className="mt-3 line-clamp-3 text-sm leading-7 text-muted">{product.description}</p>
                    ) : null}
                    <p className="mt-4 text-2xl font-extrabold">{faPrice(product.price)}</p>
                    <div className="mt-5 flex flex-wrap gap-3">
                        <button
                            type="button"
                            onClick={addToCart}
                            disabled={processing}
                            aria-busy={processing}
                            className="btn btn-primary min-h-11 flex-1 px-5 sm:flex-none"
                        >
                            {processing ? 'در حال افزودن…' : 'افزودن به سبد خرید'}
                        </button>
                        <Link href={`/courses/${product.slug}`} className="btn btn-ghost min-h-11 flex-1 px-5 sm:flex-none">
                            مشاهده دوره
                        </Link>
                    </div>
                </div>
                <div className="hero-cover order-1 lg:order-2">
                    <CourseCover product={product} className="rounded-[20px]!" />
                </div>
            </div>
        </section>
    );
}

/** Horizontal course row (spec v3 §5.4): scroll-snap, RTL, arrows only on desktop and only when cards overflow. */
function CarouselRow({ id, title, href, products }) {
    const trackRef = useRef(null);
    const [atStart, setAtStart] = useState(true);
    const [atEnd, setAtEnd] = useState(false);
    const showArrows = products.length > 4;

    function updateEdges() {
        const el = trackRef.current;
        if (!el) return;
        const max = el.scrollWidth - el.clientWidth;
        if (max <= 0) {
            setAtStart(true);
            setAtEnd(true);
            return;
        }
        // Chromium RTL: scrollLeft is 0 at the right (start) and -max at the left (end).
        setAtStart(el.scrollLeft >= -1);
        setAtEnd(el.scrollLeft <= -(max - 1));
    }

    useEffect(() => {
        updateEdges();
        window.addEventListener('resize', updateEdges);
        return () => window.removeEventListener('resize', updateEdges);
    }, []);

    function scrollStep(step) {
        const el = trackRef.current;
        if (!el) return;
        const card = el.querySelector('[data-carousel-card]');
        const distance = (card?.offsetWidth ?? 300) + 16;
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        // RTL: "next" moves the content left, so scrollLeft decreases.
        el.scrollBy({ left: step * distance, behavior: reduceMotion ? 'auto' : 'smooth' });
    }

    const arrows = showArrows ? (
        <div className="hidden gap-2 lg:flex">
            <button
                type="button"
                onClick={() => scrollStep(1)}
                disabled={atStart}
                aria-label="اسلاید قبلی"
                className="flex h-10 w-10 items-center justify-center rounded-xl border border-line text-muted transition-colors hover:text-teal disabled:opacity-40"
            >
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                </svg>
            </button>
            <button
                type="button"
                onClick={() => scrollStep(-1)}
                disabled={atEnd}
                aria-label="اسلاید بعدی"
                className="flex h-10 w-10 items-center justify-center rounded-xl border border-line text-muted transition-colors hover:text-teal disabled:opacity-40"
            >
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                </svg>
            </button>
        </div>
    ) : null;

    return (
        <section aria-labelledby={id} className="mt-8 sm:mt-10">
            <SectionHead title={title} href={href} id={id} actions={arrows} />
            <div
                ref={trackRef}
                onScroll={updateEdges}
                className="no-scrollbar -mx-4 flex snap-x snap-proximity gap-4 overflow-x-auto px-4 pb-1"
            >
                {products.map((product) => (
                    <div key={product.id} data-carousel-card className="w-[280px] shrink-0 snap-start sm:w-[300px]">
                        <CourseCard product={product} showCategory={false} />
                    </div>
                ))}
            </div>
        </section>
    );
}

const TOP_TABS = [
    { value: 'bestsellers', label: 'پرفروش‌ترین‌ها' },
    { value: 'newest', label: 'جدیدترین‌ها' },
];

/**
 * Bestsellers / newest in one section with a segmented control (spec v3 §5.4).
 * Both lists are rendered and the active one is shown (JS hide/show);
 * the active tab is reflected in the URL (?tab=...) without a reload.
 * With only one list available the control is omitted; with none the
 * whole section stays hidden.
 */
function TopCourses({ bestsellers, newest }) {
    const lists = { bestsellers, newest };
    const available = TOP_TABS.filter((tab) => lists[tab.value].length > 0);
    const [active, setActive] = useState(() => {
        const fromUrl = new URLSearchParams(window.location.search).get('tab');
        if (fromUrl && available.some((tab) => tab.value === fromUrl)) return fromUrl;
        return available[0]?.value ?? null;
    });
    const tabRefs = useRef({});

    if (available.length === 0) return null;

    const activeTab = available.find((tab) => tab.value === active) ?? available[0];
    const viewAllHref = activeTab.value === 'newest' ? '/courses?sort=newest' : '/courses';

    function selectTab(value, { focus = false } = {}) {
        setActive(value);
        const params = new URLSearchParams(window.location.search);
        params.set('tab', value);
        window.history.replaceState(null, '', `${window.location.pathname}?${params.toString()}`);
        if (focus) tabRefs.current[value]?.focus();
    }

    function onTabKeyDown(event) {
        const index = available.findIndex((tab) => tab.value === active);
        let next = null;
        // RTL: ArrowLeft moves visually left, to the next tab in DOM order.
        if (event.key === 'ArrowLeft') next = available[(index + 1) % available.length];
        else if (event.key === 'ArrowRight') next = available[(index - 1 + available.length) % available.length];
        else if (event.key === 'Home') next = available[0];
        else if (event.key === 'End') next = available[available.length - 1];
        if (next) {
            event.preventDefault();
            selectTab(next.value, { focus: true });
        }
    }

    return (
        <section aria-labelledby="home-top-title" className="mt-8 sm:mt-10">
            <SectionHead title={activeTab.label} href={viewAllHref} id="home-top-title" />
            {available.length > 1 ? (
                <div
                    role="tablist"
                    aria-label="پرفروش‌ترین‌ها و جدیدترین‌ها"
                    onKeyDown={onTabKeyDown}
                    className="relative mt-4 inline-flex rounded-full border border-line bg-surface p-1"
                >
                    <span
                        aria-hidden="true"
                        className="absolute bottom-1 top-1 w-[calc(50%-4px)] rounded-full bg-violet-dark transition-all duration-150"
                        style={{ insetInlineStart: activeTab.value === 'bestsellers' ? 4 : 'calc(50%)' }}
                    />
                    {available.map((tab) => (
                        <button
                            key={tab.value}
                            ref={(el) => {
                                tabRefs.current[tab.value] = el;
                            }}
                            type="button"
                            role="tab"
                            id={`home-tab-${tab.value}`}
                            aria-selected={activeTab.value === tab.value}
                            aria-controls={`home-panel-${tab.value}`}
                            tabIndex={activeTab.value === tab.value ? 0 : -1}
                            onClick={() => selectTab(tab.value)}
                            className={`relative z-10 min-h-11 flex-1 whitespace-nowrap rounded-full px-5 text-sm font-bold transition-colors ${
                                activeTab.value === tab.value ? 'text-white' : 'text-muted hover:text-teal'
                            }`}
                        >
                            {tab.label}
                        </button>
                    ))}
                </div>
            ) : null}
            {available.map((tab) => (
                <div
                    key={tab.value}
                    role="tabpanel"
                    id={`home-panel-${tab.value}`}
                    aria-labelledby={`home-tab-${tab.value}`}
                    className={
                        activeTab.value === tab.value
                            ? 'mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4'
                            : 'hidden'
                    }
                >
                    {lists[tab.value].map((product) => (
                        <CourseCard key={product.id} product={product} />
                    ))}
                </div>
            ))}
        </section>
    );
}

export default function Home({
    featured = null,
    categories = [],
    categoryRows = [],
    bestsellers = [],
    newest = [],
    myCourses = [],
}) {
    const hasContent =
        featured !== null ||
        categories.length > 0 ||
        categoryRows.length > 0 ||
        bestsellers.length > 0 ||
        newest.length > 0 ||
        myCourses.length > 0;

    return (
        <ShopLayout>
            <Head title="helixShop" />
            <div className="wrap">
                {featured ? <FeaturedHero product={featured} /> : null}

                {categories.length > 0 ? (
                    <section aria-labelledby="home-categories-title" className="mt-8 sm:mt-10">
                        <SectionHead title="دسته‌بندی‌ها" href="/categories" id="home-categories-title" />
                        <div className="grid grid-cols-3 gap-3 md:grid-cols-4 md:gap-4 lg:grid-cols-6">
                            {categories.slice(0, 6).map((category) => (
                                <CategoryTile key={category.id} category={category} />
                            ))}
                        </div>
                    </section>
                ) : null}

                {categoryRows.map((row) => (
                    <CarouselRow
                        key={row.category.id}
                        id={`home-row-${row.category.slug}`}
                        title={row.category.name}
                        href={`/categories/${row.category.slug}`}
                        products={row.products}
                    />
                ))}

                <TopCourses bestsellers={bestsellers} newest={newest} />

                {myCourses.length > 0 ? (
                    <CarouselRow id="home-my-courses" title="دوره‌های من" href="/my-courses" products={myCourses} />
                ) : null}

                {!hasContent ? (
                    <div className="mt-6">
                        <EmptyState
                            title="هنوز دوره‌ای در فروشگاه ثبت نشده است"
                            actionHref="/courses"
                            actionLabel="مشاهده دوره‌ها"
                        />
                    </div>
                ) : null}
            </div>
        </ShopLayout>
    );
}
