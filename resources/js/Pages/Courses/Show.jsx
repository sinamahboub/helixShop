import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import CourseCard from '../../Components/CourseCard';
import CourseCover from '../../Components/CourseCover';
import ShopLayout from '../../Layouts/ShopLayout';
import { faDate, faNumber, faPrice } from '../../lib/format';

function BuyButton({ product, hasAccess, canBuy, large = false }) {
    const { post, processing } = useForm({ product_id: product.id, quantity: 1 });

    function addToCart(event) {
        event.preventDefault();
        post('/cart');
    }

    if (hasAccess) {
        return (
            <Link href="/my-courses" className={`btn btn-primary w-full ${large ? 'min-h-12' : ''}`}>
                مشاهده دوره
            </Link>
        );
    }

    if (!canBuy) {
        return (
            <button type="button" disabled className={`btn btn-primary w-full ${large ? 'min-h-12' : ''}`}>
                ناموجود
            </button>
        );
    }

    return (
        <button
            type="button"
            onClick={addToCart}
            disabled={processing}
            aria-busy={processing}
            className={`btn btn-primary w-full ${large ? 'min-h-12' : ''}`}
        >
            {processing ? 'در حال افزودن…' : 'افزودن به سبد خرید'}
        </button>
    );
}

function ChapterAccordion({ chapters }) {
    const [openId, setOpenId] = useState(chapters.length > 0 ? chapters[0].id : null);

    return (
        <div className="flex flex-col gap-3">
            {chapters.map((chapter) => {
                const open = openId === chapter.id;
                return (
                    <div key={chapter.id} className="panel overflow-hidden">
                        <h3>
                            <button
                                type="button"
                                aria-expanded={open}
                                aria-controls={`chapter-panel-${chapter.id}`}
                                id={`chapter-button-${chapter.id}`}
                                onClick={() => setOpenId(open ? null : chapter.id)}
                                className="flex w-full items-center justify-between gap-3 px-4 py-3.5 text-start"
                            >
                                <span className="min-w-0">
                                    <span className="block truncate text-sm font-bold">{chapter.title}</span>
                                    <span className="text-xs text-muted">{faNumber(chapter.lessons.length)} درس</span>
                                </span>
                                <svg
                                    aria-hidden="true"
                                    width="18"
                                    height="18"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    strokeWidth="2"
                                    className={`shrink-0 transition-transform ${open ? 'rotate-180' : ''}`}
                                >
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                </svg>
                            </button>
                        </h3>
                        {open ? (
                            <div
                                id={`chapter-panel-${chapter.id}`}
                                role="region"
                                aria-labelledby={`chapter-button-${chapter.id}`}
                                className="border-t border-line px-4 py-2"
                            >
                                <ul className="flex flex-col">
                                    {chapter.lessons.map((lesson) => (
                                        <li
                                            key={lesson.id}
                                            className="flex items-center justify-between gap-3 border-b border-line/50 py-2.5 text-sm last:border-0"
                                        >
                                            <span>{lesson.title}</span>
                                            {lesson.is_preview ? (
                                                <span className="chip shrink-0">
                                                    <svg aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                                        <path strokeLinecap="round" strokeLinejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                                        <path strokeLinecap="round" strokeLinejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    </svg>
                                                    پیش‌نمایش
                                                </span>
                                            ) : null}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ) : null}
                    </div>
                );
            })}
        </div>
    );
}

export default function CourseShow({ product, similar, has_access, can_buy }) {
    const tabs = [{ id: 'description', label: 'توضیحات دوره' }];
    if (product.chapter_count > 0) {
        tabs.push({ id: 'chapters', label: 'سرفصل‌ها' });
    }
    const initialTab =
        typeof window !== 'undefined' && window.location.hash === '#chapters' && product.chapter_count > 0
            ? 'chapters'
            : 'description';
    const [activeTab, setActiveTab] = useState(initialTab);
    const [expanded, setExpanded] = useState(false);

    function selectTab(id) {
        setActiveTab(id);
        const url = new URL(window.location.href);
        url.hash = id;
        window.history.replaceState({}, '', url);
    }

    const longDescription = (product.description ?? '').length > 600;
    const shownDescription =
        longDescription && !expanded ? `${product.description.slice(0, 600)}…` : product.description;

    return (
        <ShopLayout hideBottomNav>
            <Head title={`${product.title} — helixShop`} />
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
                        {product.category ? (
                            <>
                                <li aria-hidden="true">‹</li>
                                <li>
                                    <Link href={`/categories/${product.category.slug}`} className="hover:text-teal">
                                        {product.category.name}
                                    </Link>
                                </li>
                            </>
                        ) : null}
                        <li aria-hidden="true">‹</li>
                        <li aria-current="page" className="max-w-60 truncate font-semibold text-ink">
                            {product.title}
                        </li>
                    </ol>
                </nav>

                <div className="mt-6 flex flex-col gap-6 lg:grid lg:grid-cols-[65%_30%] lg:justify-between lg:gap-0">
                    <div className="contents lg:block lg:space-y-6">
                        <div className="order-2 lg:order-none">
                            {product.category ? (
                                <Link
                                    href={`/categories/${product.category.slug}`}
                                    className="chip mb-3 hover:border-violet hover:text-teal"
                                >
                                    {product.category.name}
                                </Link>
                            ) : null}
                            <h1 className="text-balance text-2xl font-extrabold leading-snug sm:text-[28px]">{product.title}</h1>
                            <p className="mt-3 flex flex-wrap items-center gap-x-3 gap-y-2 text-sm text-muted">
                                <span>منتشر شده در {faDate(product.created_at)}</span>
                                {product.is_new ? <span className="chip chip-new">جدید</span> : null}
                            </p>
                        </div>

                        <div
                            role="tablist"
                            aria-label="بخش‌های دوره"
                            className="order-8 sticky top-[110px] z-30 flex gap-1 overflow-x-auto border-b border-line bg-night py-1 lg:order-none lg:top-[100px]"
                        >
                            {tabs.map((tab, index) => (
                                <button
                                    key={tab.id}
                                    type="button"
                                    role="tab"
                                    aria-selected={activeTab === tab.id}
                                    tabIndex={activeTab === tab.id ? 0 : -1}
                                    onClick={() => selectTab(tab.id)}
                                    onKeyDown={(event) => {
                                        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
                                            const next = tabs[(index + 1) % tabs.length];
                                            selectTab(next.id);
                                            document.getElementById(`tab-${next.id}`)?.focus();
                                        }
                                        if (event.key === 'Home') {
                                            selectTab(tabs[0].id);
                                            document.getElementById(`tab-${tabs[0].id}`)?.focus();
                                        }
                                        if (event.key === 'End') {
                                            const last = tabs[tabs.length - 1];
                                            selectTab(last.id);
                                            document.getElementById(`tab-${last.id}`)?.focus();
                                        }
                                    }}
                                    id={`tab-${tab.id}`}
                                    className={`shrink-0 border-b-[3px] px-4 py-2.5 text-sm font-bold ${
                                        activeTab === tab.id
                                            ? 'border-violet text-ink'
                                            : 'border-transparent text-muted hover:text-ink'
                                    }`}
                                >
                                    {tab.label}
                                </button>
                            ))}
                        </div>

                        <div role="tabpanel" aria-labelledby={`tab-${activeTab}`} className="order-9 lg:order-none">
                            {activeTab === 'description' ? (
                                <section aria-label="توضیحات دوره">
                                    {product.description ? (
                                        <>
                                            <p className="max-w-[80ch] whitespace-pre-line text-[15px] leading-8">{shownDescription}</p>
                                            {longDescription ? (
                                                <button
                                                    type="button"
                                                    onClick={() => setExpanded((value) => !value)}
                                                    className="mt-3 text-sm font-bold text-teal hover:text-teal-light"
                                                >
                                                    {expanded ? 'مشاهده کمتر' : 'مشاهده ادامه معرفی'}
                                                </button>
                                            ) : null}
                                        </>
                                    ) : (
                                        <p className="text-sm text-muted">برای این دوره توضیحی ثبت نشده است.</p>
                                    )}
                                </section>
                            ) : (
                                <section aria-label="سرفصل‌های دوره">
                                    <h2 className="mb-1 text-lg font-bold">سرفصل‌های دوره</h2>
                                    <p className="mb-4 text-sm text-muted">
                                        {faNumber(product.chapter_count)} فصل، {faNumber(product.lesson_count)} درس
                                    </p>
                                    <ChapterAccordion chapters={product.chapters} />
                                </section>
                            )}
                        </div>

                        {similar.length > 0 ? (
                            <section aria-labelledby="similar-title" className="order-14 lg:order-none">
                                <div className="mb-4 flex items-center justify-between gap-4">
                                    <h2 id="similar-title" className="flex items-center gap-3 text-xl font-bold">
                                        <span className="helix-mark" aria-hidden="true" />
                                        دوره‌های مشابه
                                    </h2>
                                    {product.category ? (
                                        <Link
                                            href={`/categories/${product.category.slug}`}
                                            className="shrink-0 text-sm font-bold text-teal hover:text-teal-light"
                                        >
                                            مشاهده دوره‌های مشابه
                                        </Link>
                                    ) : null}
                                </div>
                                <div className="no-scrollbar -mx-4 flex gap-4 overflow-x-auto px-4 pb-1">
                                    {similar.map((item) => (
                                        <div key={item.id} className="w-[280px] shrink-0 sm:w-[300px]">
                                            <CourseCard product={item} showCategory={false} />
                                        </div>
                                    ))}
                                </div>
                            </section>
                        ) : null}
                    </div>

                    <div className="contents lg:sticky lg:top-[100px] lg:block lg:self-start lg:space-y-4">
                        <div className="order-1 lg:order-none">
                            <CourseCover product={product} />
                        </div>

                        <div className="card order-5 p-4 lg:order-none">
                            <p className="text-2xl font-extrabold">
                                {faPrice(product.price)}
                            </p>
                            <div className="mt-4 flex flex-col gap-2">
                                <BuyButton product={product} hasAccess={has_access} canBuy={can_buy} large />
                                <Link href="/courses" className="btn btn-ghost w-full">
                                    بازگشت به فروشگاه
                                </Link>
                            </div>
                            <ul className="mt-5 flex flex-col gap-3 border-t border-line pt-4 text-sm">
                                <li className="flex items-center gap-2">
                                    <span aria-hidden="true" className="flex h-6 w-6 items-center justify-center rounded-full bg-success-bg text-success">
                                        ✓
                                    </span>
                                    دسترسی بعد از پرداخت
                                </li>
                                <li className="flex items-center gap-2">
                                    <span aria-hidden="true" className="flex h-6 w-6 items-center justify-center rounded-full bg-success-bg text-success">
                                        ✓
                                    </span>
                                    پشتیبانی
                                </li>
                                {product.access_duration_days !== null ? (
                                    <li className="flex items-center gap-2">
                                        <span aria-hidden="true" className="flex h-6 w-6 items-center justify-center rounded-full bg-success-bg text-success">
                                            ✓
                                        </span>
                                        مدت دسترسی: {faNumber(product.access_duration_days)} روز
                                    </li>
                                ) : null}
                                {product.has_file ? (
                                    <li className="flex items-center gap-2">
                                        <span aria-hidden="true" className="flex h-6 w-6 items-center justify-center rounded-full bg-success-bg text-success">
                                            ✓
                                        </span>
                                        دانلود فایل دوره پس از خرید
                                    </li>
                                ) : null}
                            </ul>
                            <p className="mt-4 border-t border-line pt-4 text-xs leading-5 text-muted">
                                این محصول دیجیتال است؛ پس از پرداخت موفق، دسترسی شما فعال می‌شود.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div className="fixed inset-x-0 bottom-0 z-50 border-t border-line bg-night/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden">
                <div className="flex h-16 items-center gap-3 px-4">
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-bold">{product.title}</p>
                        <p className="text-sm font-bold text-teal">{faPrice(product.price)}</p>
                    </div>
                    <div className="w-44 shrink-0">
                        <BuyButton product={product} hasAccess={has_access} canBuy={can_buy} />
                    </div>
                </div>
            </div>
        </ShopLayout>
    );
}
