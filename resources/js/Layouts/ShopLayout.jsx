import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { faNumber } from '../lib/format';

function useDropdown() {
    const [open, setOpen] = useState(false);
    const rootRef = useRef(null);
    const buttonRef = useRef(null);

    useEffect(() => {
        if (!open) return undefined;

        function onKeyDown(event) {
            if (event.key === 'Escape') {
                setOpen(false);
                buttonRef.current?.focus();
            }
        }

        function onPointerDown(event) {
            if (rootRef.current && !rootRef.current.contains(event.target)) {
                setOpen(false);
            }
        }

        document.addEventListener('keydown', onKeyDown);
        document.addEventListener('pointerdown', onPointerDown);
        return () => {
            document.removeEventListener('keydown', onKeyDown);
            document.removeEventListener('pointerdown', onPointerDown);
        };
    }, [open ]);

    return { open, setOpen, rootRef, buttonRef };
}

function SearchBox({ className = '' }) {
    const { url } = usePage();
    const initial = new URLSearchParams(url.split('?')[1] ?? '').get('q') ?? '';
    const [value, setValue] = useState(initial);

    return (
        <form action="/courses" method="get" role="search" className={className}>
            <label htmlFor="header-search" className="sr-only">
                جستجو در دوره‌ها
            </label>
            <div className="relative">
                <input
                    id="header-search"
                    name="q"
                    type="search"
                    inputMode="search"
                    autoComplete="off"
                    value={value}
                    onChange={(event) => setValue(event.target.value)}
                    placeholder="جستجو در helixShop…"
                    aria-label="جستجو در دوره‌ها"
                    className="input h-11 rounded-full pe-11"
                />
                <button
                    type="submit"
                    aria-label="جستجو"
                    className="absolute end-1 top-1/2 flex h-11 w-11 sm:h-8 sm:w-8 -translate-y-1/2 items-center justify-center rounded-full text-muted hover:text-teal"
                >
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                        <path
                            strokeLinecap="round"
                            strokeLinejoin="round"
                            d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"
                        />
                    </svg>
                </button>
            </div>
        </form>
    );
}

function NavLink({ href, active, children }) {
    return (
        <Link
            href={href}
            aria-current={active ? 'page' : undefined}
            className={`flex items-center gap-2 rounded-full px-3 py-1.5 text-sm font-medium transition-colors ${
                active ? 'bg-violet-dark text-white' : 'text-ink hover:bg-surface-2 hover:text-teal'
            }`}
        >
            {active ? <span className="h-4 w-1 rounded-full bg-teal" aria-hidden="true" /> : null}
            {children}
        </Link>
    );
}

export default function ShopLayout({ children, hideBottomNav = false }) {
    const { props } = usePage();
    const { auth, cartCount, myCoursesCount, navCategories, flash } = props;
    const user = auth?.user ?? null;
    const currentUrl = props.url ?? '/';
    const currentPath = currentUrl.split('?')[0];

    const categoriesMenu = useDropdown();
    const userMenu = useDropdown();
    const [drawerOpen, setDrawerOpen] = useState(false);
    const hamburgerRef = useRef(null);

    useEffect(() => {
        if (drawerOpen) return undefined;

        function onKeyDown(event) {
            if (event.key === 'Escape') {
                setDrawerOpen(false);
                hamburgerRef.current?.focus();
            }
        }

        document.addEventListener('keydown', onKeyDown);
        return () => document.removeEventListener('keydown', onKeyDown);
    }, [drawerOpen ]);

    function logout(event) {
        event.preventDefault();
        router.post('/logout');
    }

    const secondRowLinks = [
        { href: '/', label: 'خانه', active: currentPath === '/' },
        { href: '/categories', label: 'دسته‌بندی‌ها', active: currentPath === '/categories' },
        { href: '/courses', label: 'همه دوره‌ها', active: currentPath === '/courses' },
        ...navCategories.map((category) => ({
            href: `/categories/${category.slug}`,
            label: category.name,
            active: currentPath === `/categories/${category.slug}`,
        })),
    ];

    if (user) {
        if (myCoursesCount > 0) {
            secondRowLinks.push({ href: '/my-courses', label: 'دوره‌های من', active: currentPath === '/my-courses' });
        }
        secondRowLinks.push({ href: '/orders', label: 'سفارش‌های من', active: currentPath.startsWith('/orders') });
    }

    return (
        <div className="flex min-h-screen flex-col">
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-2 focus:z-[60] focus:rounded-lg focus:bg-violet-dark focus:px-4 focus:py-2 focus:text-white"
            >
                پرش به محتوای اصلی
            </a>

            <header className="sticky top-0 z-50 border-b border-line bg-night/95 backdrop-blur">
                <div className="wrap flex h-[54px] items-center gap-3">
                    <button
                        type="button"
                        ref={hamburgerRef}
                        onClick={() => setDrawerOpen(true)}
                        aria-label="باز کردن منو"
                        aria-expanded={drawerOpen}
                        className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-ink hover:bg-surface-2 lg:hidden"
                    >
                        <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                            <path strokeLinecap="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>

                    <Link href="/" className="flex min-h-11 shrink-0 items-baseline gap-2" translate="no">
                        <span className="text-lg font-extrabold tracking-tight">
                            helix<span className="text-teal">Shop</span>
                        </span>
                        <span className="hidden text-[11px] text-muted min-[480px]:inline">فروشگاه آموزشی</span>
                    </Link>

                    <div ref={categoriesMenu.rootRef} className="relative hidden shrink-0 lg:block">
                        <button
                            type="button"
                            ref={categoriesMenu.buttonRef}
                            onClick={() => categoriesMenu.setOpen((value) => !value)}
                            aria-haspopup="menu"
                            aria-expanded={categoriesMenu.open}
                            aria-controls="categories-menu"
                            className="btn btn-ghost min-h-11 px-3 text-[13px]"
                        >
                            <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                                <circle cx="5" cy="5" r="1.8" />
                                <circle cx="12" cy="5" r="1.8" />
                                <circle cx="19" cy="5" r="1.8" />
                                <circle cx="5" cy="12" r="1.8" />
                                <circle cx="12" cy="12" r="1.8" />
                                <circle cx="19" cy="12" r="1.8" />
                                <circle cx="5" cy="19" r="1.8" />
                                <circle cx="12" cy="19" r="1.8" />
                                <circle cx="19" cy="19" r="1.8" />
                            </svg>
                            دسته‌بندی دوره‌ها
                        </button>
                        {categoriesMenu.open ? (
                            <div
                                id="categories-menu"
                                role="menu"
                                className="panel absolute start-0 top-[calc(100%+8px)] w-64 p-2 shadow-xl shadow-black/40"
                            >
                                {navCategories.map((category) => (
                                    <Link
                                        key={category.id}
                                        role="menuitem"
                                        href={`/categories/${category.slug}`}
                                        onClick={() => categoriesMenu.setOpen(false)}
                                        className="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm hover:bg-surface-2 hover:text-teal"
                                    >
                                        {category.name}
                                        <span className="text-xs text-muted">{faNumber(category.product_count)} دوره</span>
                                    </Link>
                                ))}
                                <Link
                                    role="menuitem"
                                    href="/categories"
                                    onClick={() => categoriesMenu.setOpen(false)}
                                    className="mt-1 flex rounded-xl border-t border-line px-3 py-2.5 text-sm font-bold text-teal hover:bg-surface-2"
                                >
                                    مشاهده همه دسته‌ها
                                </Link>
                            </div>
                        ) : null}
                    </div>

                    <SearchBox className="hidden min-w-0 flex-1 md:block md:max-w-[520px]" />

                    <div className="ms-auto flex shrink-0 items-center gap-1 sm:gap-2">
                        {user ? (
                            <>
                                {myCoursesCount > 0 ? (
                                    <Link href="/my-courses" className="btn btn-ghost hidden min-h-11 px-3 text-[13px] sm:inline-flex">
                                        دوره‌های من
                                    </Link>
                                ) : null}
                                <div ref={userMenu.rootRef} className="relative">
                                    <button
                                        type="button"
                                        ref={userMenu.buttonRef}
                                        onClick={() => userMenu.setOpen((value) => !value)}
                                        aria-haspopup="menu"
                                        aria-expanded={userMenu.open}
                                        aria-controls="user-menu"
                                        className="btn btn-ghost min-h-11 max-w-40 px-3 text-[13px]"
                                    >
                                        <span className="truncate">{user.name}</span>
                                        <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </button>
                                    {userMenu.open ? (
                                        <div
                                            id="user-menu"
                                            role="menu"
                                            className="panel absolute end-0 top-[calc(100%+8px)] w-56 p-2 shadow-xl shadow-black/40"
                                        >
                                            {myCoursesCount > 0 ? (
                                                <Link
                                                    role="menuitem"
                                                    href="/my-courses"
                                                    onClick={() => userMenu.setOpen(false)}
                                                    className="block rounded-xl px-3 py-2.5 text-sm hover:bg-surface-2 hover:text-teal"
                                                >
                                                    دوره‌های من
                                                </Link>
                                            ) : null}
                                            <Link
                                                role="menuitem"
                                                href="/orders"
                                                onClick={() => userMenu.setOpen(false)}
                                                className="block rounded-xl px-3 py-2.5 text-sm hover:bg-surface-2 hover:text-teal"
                                            >
                                                سفارش‌های من
                                            </Link>
                                            <button
                                                type="button"
                                                role="menuitem"
                                                onClick={logout}
                                                className="block w-full rounded-xl px-3 py-2.5 text-start text-sm text-danger hover:bg-surface-2"
                                            >
                                                خروج
                                            </button>
                                        </div>
                                    ) : null}
                                </div>
                            </>
                        ) : (
                            <>
                                <Link href="/login" className="btn btn-primary min-h-11 px-4 text-[13px]">
                                    ورود
                                </Link>
                                <Link href="/register" className="btn btn-ghost hidden min-h-11 px-4 text-[13px] sm:inline-flex">
                                    ثبت‌نام
                                </Link>
                            </>
                        )}
                        <Link
                            href="/cart"
                            aria-label={cartCount > 0 ? `سبد خرید، ${faNumber(cartCount)} مورد` : 'سبد خرید'}
                            className="relative flex h-11 w-11 items-center justify-center rounded-xl text-ink hover:bg-surface-2"
                        >
                            <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
                                <path
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                    d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"
                                />
                            </svg>
                            {cartCount > 0 ? (
                                <span
                                    aria-live="polite"
                                    className="absolute -end-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-violet-dark px-1 text-[11px] font-bold text-white"
                                >
                                    {faNumber(cartCount)}
                                </span>
                            ) : null}
                        </Link>
                    </div>
                </div>

                <div className="border-t border-line px-3 py-2 md:hidden">
                    <SearchBox />
                </div>

                <nav aria-label="دسته‌ها" className="hidden border-t border-line lg:block">
                    <div className="wrap no-scrollbar flex h-11 items-center gap-2 overflow-x-auto">
                        {secondRowLinks.map((link) => (
                            <NavLink key={link.href + link.label} href={link.href} active={link.active}>
                                {link.label}
                            </NavLink>
                        ))}
                    </div>
                </nav>
            </header>

            {drawerOpen ? (
                <div className="fixed inset-0 z-[70] lg:hidden" role="dialog" aria-modal="true" aria-label="منوی اصلی">
                    <button
                        type="button"
                        aria-label="بستن منو"
                        onClick={() => {
                            setDrawerOpen(false);
                            hamburgerRef.current?.focus();
                        }}
                        className="absolute inset-0 bg-black/60"
                    />
                    <div className="absolute inset-y-0 start-0 flex w-[80%] max-w-[320px] flex-col overflow-y-auto bg-surface p-4">
                        <div className="mb-4 flex items-center justify-between">
                            <span className="text-lg font-extrabold" translate="no">
                                helix<span className="text-teal">Shop</span>
                            </span>
                            <button
                                type="button"
                                aria-label="بستن منو"
                                onClick={() => {
                                    setDrawerOpen(false);
                                    hamburgerRef.current?.focus();
                                }}
                                className="flex h-11 w-11 items-center justify-center rounded-xl hover:bg-surface-2"
                            >
                                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                        <nav aria-label="منوی موبایل" className="flex flex-col gap-1">
                            {secondRowLinks.map((link) => (
                                <Link
                                    key={link.href + link.label}
                                    href={link.href}
                                    aria-current={link.active ? 'page' : undefined}
                                    onClick={() => setDrawerOpen(false)}
                                    className={`rounded-xl px-3 py-3 text-sm font-semibold ${
                                        link.active ? 'bg-violet-dark text-white' : 'hover:bg-surface-2'
                                    }`}
                                >
                                    {link.label}
                                </Link>
                            ))}
                            {user ? (
                                <button
                                    type="button"
                                    onClick={logout}
                                    className="rounded-xl px-3 py-3 text-start text-sm font-semibold text-danger hover:bg-surface-2"
                                >
                                    خروج
                                </button>
                            ) : (
                                <Link
                                    href="/register"
                                    onClick={() => setDrawerOpen(false)}
                                    className="rounded-xl px-3 py-3 text-sm font-semibold hover:bg-surface-2"
                                >
                                    ثبت‌نام
                                </Link>
                            )}
                        </nav>
                    </div>
                </div>
            ) : null}

            {flash?.success ? (
                <div role="status" aria-live="polite" className="wrap mt-4">
                    <p className="rounded-xl border border-success/40 bg-success-bg px-4 py-3 text-sm font-semibold text-success">
                        {flash.success}
                    </p>
                </div>
            ) : null}
            {flash?.error ? (
                <div role="alert" className="wrap mt-4">
                    <p className="rounded-xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm font-semibold text-danger">
                        {flash.error}
                    </p>
                </div>
            ) : null}
            {props.errors?.cart ? (
                <div role="alert" className="wrap mt-4">
                    <p className="rounded-xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm font-semibold text-danger">
                        {props.errors.cart}
                    </p>
                </div>
            ) : null}
            {flash?.status === 'verification-link-sent' ? (
                <div role="status" aria-live="polite" className="wrap mt-4">
                    <p className="rounded-xl border border-success/40 bg-success-bg px-4 py-3 text-sm font-semibold text-success">
                        لینک تایید تازه به ایمیل شما فرستاده شد.
                    </p>
                </div>
            ) : null}

            <main id="main-content" className="flex-1 pb-24 lg:pb-12">
                {children}
            </main>

            <footer className="border-t border-line bg-night">
                <div className="wrap grid grid-cols-2 gap-8 py-10 md:grid-cols-4">
                    <div className="col-span-2 md:col-span-1">
                        <p className="text-lg font-extrabold" translate="no">
                            helix<span className="text-teal">Shop</span>
                        </p>
                        <p className="mt-3 max-w-60 text-sm leading-6 text-muted">
                            فروشگاه آموزشی؛ دوره‌های آموزشی — پس از پرداخت، دسترسی شما فعال می‌شود.
                        </p>
                    </div>
                    <nav aria-label="دسته‌ها">
                        <h2 className="mb-3 text-sm font-bold">دسته‌ها</h2>
                        <ul className="flex flex-col gap-2">
                            {navCategories.map((category) => (
                                <li key={category.id}>
                                    <Link
                                        href={`/categories/${category.slug}`}
                                        className="inline-block py-1 text-sm text-muted hover:text-teal"
                                    >
                                        {category.name} — {faNumber(category.product_count)} دوره
                                    </Link>
                                </li>
                            ))}
                            <li>
                                <Link href="/categories" className="inline-block py-1 text-sm text-muted hover:text-teal">
                                    مشاهده همه دسته‌ها
                                </Link>
                            </li>
                        </ul>
                    </nav>
                    <nav aria-label="میانبرها">
                        <h2 className="mb-3 text-sm font-bold">میانبرها</h2>
                        <ul className="flex flex-col gap-2">
                            <li>
                                <Link href="/" className="inline-block py-1 text-sm text-muted hover:text-teal">
                                    خانه
                                </Link>
                            </li>
                            <li>
                                <Link href="/categories" className="inline-block py-1 text-sm text-muted hover:text-teal">
                                    دسته‌بندی‌ها
                                </Link>
                            </li>
                            <li>
                                <Link href="/courses" className="inline-block py-1 text-sm text-muted hover:text-teal">
                                    جستجوی دوره‌ها
                                </Link>
                            </li>
                            <li>
                                <Link href="/cart" className="inline-block py-1 text-sm text-muted hover:text-teal">
                                    سبد خرید
                                </Link>
                            </li>
                        </ul>
                    </nav>
                    <nav aria-label="پشتیبانی">
                        <h2 className="mb-3 text-sm font-bold">پشتیبانی</h2>
                        <ul className="flex flex-col gap-2">
                            {user ? (
                                <>
                                    {myCoursesCount > 0 ? (
                                        <li>
                                            <Link href="/my-courses" className="inline-block py-1 text-sm text-muted hover:text-teal">
                                                دوره‌های من
                                            </Link>
                                        </li>
                                    ) : null}
                                    <li>
                                        <Link href="/orders" className="inline-block py-1 text-sm text-muted hover:text-teal">
                                            سفارش‌های من
                                        </Link>
                                    </li>
                                </>
                            ) : (
                                <>
                                    <li>
                                        <Link href="/login" className="inline-block py-1 text-sm text-muted hover:text-teal">
                                            ورود
                                        </Link>
                                    </li>
                                    <li>
                                        <Link href="/register" className="inline-block py-1 text-sm text-muted hover:text-teal">
                                            ثبت‌نام
                                        </Link>
                                    </li>
                                </>
                            )}
                            <li>
                                <Link href="/courses" className="inline-block py-1 text-sm text-muted hover:text-teal">
                                    جستجوی دوره‌ها
                                </Link>
                            </li>
                        </ul>
                    </nav>
                </div>
                <div className="border-t border-line">
                    <p className="wrap py-4 text-center text-xs text-muted">
                        © 2026 helixShop — فروشگاه آموزشی | تمامی حقوق محفوظ است
                    </p>
                </div>
            </footer>

            {!hideBottomNav ? (
                <nav
                    aria-label="ناوبری پایین"
                    className="fixed inset-x-0 bottom-0 z-50 border-t border-line bg-night/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden"
                >
                    <div className="grid h-[60px] grid-cols-5">
                        <Link
                            href="/"
                            aria-current={currentPath === '/' ? 'page' : undefined}
                            className={`flex flex-col items-center justify-center gap-1 text-[11px] ${
                                currentPath === '/' ? 'font-bold text-teal' : 'text-muted'
                            }`}
                        >
                            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" />
                            </svg>
                            خانه
                        </Link>
                        <Link
                            href="/categories"
                            aria-current={currentPath.startsWith('/categories') ? 'page' : undefined}
                            className={`flex flex-col items-center justify-center gap-1 text-[11px] ${
                                currentPath.startsWith('/categories') ? 'font-bold text-teal' : 'text-muted'
                            }`}
                        >
                            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                            </svg>
                            دسته‌ها
                        </Link>
                        <Link
                            href="/courses"
                            aria-current={currentPath === '/courses' ? 'page' : undefined}
                            className={`flex flex-col items-center justify-center gap-1 text-[11px] ${
                                currentPath === '/courses' ? 'font-bold text-teal' : 'text-muted'
                            }`}
                        >
                            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                            جستجو
                        </Link>
                        <Link
                            href="/cart"
                            aria-current={currentPath === '/cart' ? 'page' : undefined}
                            className={`relative flex flex-col items-center justify-center gap-1 text-[11px] ${
                                currentPath === '/cart' ? 'font-bold text-teal' : 'text-muted'
                            }`}
                        >
                            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" />
                            </svg>
                            سبد خرید
                            {cartCount > 0 ? (
                                <span className="absolute end-3 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-violet-dark px-1 text-[10px] font-bold text-white">
                                    {faNumber(cartCount)}
                                </span>
                            ) : null}
                        </Link>
                        <Link
                            href={user ? '/orders' : '/login'}
                            aria-current={user && currentPath.startsWith('/orders') ? 'page' : undefined}
                            className={`flex flex-col items-center justify-center gap-1 text-[11px] ${
                                user && currentPath.startsWith('/orders') ? 'font-bold text-teal' : 'text-muted'
                            }`}
                        >
                            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                            {user ? 'سفارش‌ها' : 'ورود'}
                        </Link>
                    </div>
                </nav>
            ) : null}
        </div>
    );
}
