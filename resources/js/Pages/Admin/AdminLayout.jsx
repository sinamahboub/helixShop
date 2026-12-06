import { Head, Link, usePage } from '@inertiajs/react';

const NAV_LINKS = [
    { href: '/admin', label: 'داشبورد', match: (path) => path === '/admin' },
    { href: '/admin/products', label: 'محصولات', match: (path) => path.startsWith('/admin/products') },
    { href: '/admin/categories', label: 'دسته‌بندی‌ها', match: (path) => path.startsWith('/admin/categories') },
    { href: '/admin/orders', label: 'سفارش‌ها', match: (path) => path.startsWith('/admin/orders') },
    { href: '/admin/coupons', label: 'کوپن‌ها', match: (path) => path.startsWith('/admin/coupons') },
    { href: '/admin/users', label: 'کاربران', match: (path) => path.startsWith('/admin/users') },
    { href: '/admin/audit-logs', label: 'گزارش‌های مدیریت', match: (path) => path.startsWith('/admin/audit-logs') },
];

export function Pagination({ links }) {
    if (!links || links.length <= 3) {
        return null;
    }

    return (
        <nav aria-label="صفحه‌بندی" className="mt-6 flex flex-wrap items-center justify-center gap-2">
            {links.map((link, index) => (
                <span key={index}>
                    {link.url ? (
                        <Link
                            href={link.url}
                            aria-current={link.active ? 'page' : undefined}
                            className={`flex min-h-11 min-w-11 items-center justify-center rounded-xl border px-3 text-sm ${
                                link.active
                                    ? 'border-violet bg-violet-dark font-bold text-white'
                                    : 'border-line hover:border-violet hover:text-teal'
                            }`}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ) : (
                        <span
                            className="flex min-h-11 min-w-11 items-center justify-center rounded-xl border border-line px-3 text-sm text-muted opacity-60"
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    )}
                </span>
            ))}
        </nav>
    );
}

export function FieldError({ message }) {
    if (!message) {
        return null;
    }

    return <p className="mt-1 text-xs font-semibold text-danger">{message}</p>;
}

export default function AdminLayout({ title, children }) {
    const { props } = usePage();
    const { flash } = props;
    const currentPath = (props.url ?? '/').split('?')[0];

    return (
        <div className="flex min-h-screen flex-col">
            <Head title={`${title} — پنل مدیریت helixShop`} />
            <header className="sticky top-0 z-50 border-b border-line bg-night/95 backdrop-blur">
                <div className="wrap flex h-[54px] items-center gap-3">
                    <Link href="/admin" className="shrink-0 text-lg font-extrabold" translate="no">
                        helix<span className="text-teal">Shop</span>
                        <span className="ms-2 text-xs font-semibold text-muted">پنل مدیریت</span>
                    </Link>
                    <Link href="/" className="btn btn-ghost ms-auto min-h-11 px-3 text-[13px]">
                        مشاهده فروشگاه
                    </Link>
                </div>
                <nav aria-label="بخش‌های پنل مدیریت" className="border-t border-line">
                    <div className="wrap no-scrollbar flex h-11 items-center gap-2 overflow-x-auto">
                        {NAV_LINKS.map((link) => (
                            <Link
                                key={link.href}
                                href={link.href}
                                aria-current={link.match(currentPath) ? 'page' : undefined}
                                className={`flex shrink-0 items-center rounded-full px-3 py-1.5 text-sm font-medium transition-colors ${
                                    link.match(currentPath)
                                        ? 'bg-violet-dark text-white'
                                        : 'text-ink hover:bg-surface-2 hover:text-teal'
                                }`}
                            >
                                {link.label}
                            </Link>
                        ))}
                    </div>
                </nav>
            </header>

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

            <main id="main-content" className="flex-1 pb-12">
                <div className="wrap">
                    <h1 className="mt-6 text-2xl font-extrabold sm:text-[28px]">{title}</h1>
                    {children}
                </div>
            </main>
        </div>
    );
}
