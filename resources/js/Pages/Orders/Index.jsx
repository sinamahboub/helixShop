import { Head, Link } from '@inertiajs/react';
import EmptyState from '../../Components/EmptyState';
import ShopLayout from '../../Layouts/ShopLayout';
import { faDate, faNumber, faPrice } from '../../lib/format';

export const ORDER_STATUS_LABELS = {
    pending: 'در انتظار',
    processing: 'در حال انجام',
    completed: 'تکمیل‌شده',
    cancelled: 'لغوشده',
};

export const PAYMENT_STATUS_LABELS = {
    unpaid: 'پرداخت‌نشده',
    pending: 'در انتظار پرداخت',
    successful: 'پرداخت‌شده',
    failed: 'ناموفق',
    cancelled: 'لغوشده',
    refunded: 'بازپرداخت‌شده',
};

export function StatusBadge({ value, labels, tone }) {
    return <span className={`chip ${tone === 'success' ? 'chip-new' : ''}`}>{labels[value] ?? value}</span>;
}

export default function OrdersIndex({ orders }) {
    return (
        <ShopLayout>
            <Head title="سفارش‌های من — helixShop" />
            <div className="wrap">
                <h1 className="mt-6 text-2xl font-extrabold sm:text-[28px]">سفارش‌های من</h1>

                {orders.data.length === 0 ? (
                    <div className="mt-6">
                        <EmptyState title="هنوز سفارشی ثبت نکرده‌اید" actionHref="/courses" actionLabel="مشاهده دوره‌ها" />
                    </div>
                ) : (
                    <>
                        <ul className="mt-6 flex flex-col gap-4">
                            {orders.data.map((order) => (
                                <li key={order.id} className="card p-4 sm:p-5">
                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <Link
                                            href={`/orders/${order.id}`}
                                            className="text-base font-bold hover:text-teal"
                                        >
                                            سفارش {order.order_number}
                                        </Link>
                                        <div className="flex flex-wrap gap-2">
                                            <StatusBadge value={order.order_status} labels={ORDER_STATUS_LABELS} />
                                            <StatusBadge
                                                value={order.payment_status}
                                                labels={PAYMENT_STATUS_LABELS}
                                                tone={order.payment_status === 'successful' ? 'success' : undefined}
                                            />
                                        </div>
                                    </div>
                                    <p className="mt-2 text-sm text-muted">
                                        {faDate(order.created_at)} — {faNumber(order.items_count)} قلم
                                    </p>
                                    <div className="mt-3 flex flex-wrap items-center justify-between gap-3">
                                        <p className="text-base font-bold">{faPrice(order.payable_amount)}</p>
                                        <Link href={`/orders/${order.id}`} className="btn btn-ghost min-h-11 px-4 text-[13px]">
                                            مشاهده سفارش
                                        </Link>
                                    </div>
                                </li>
                            ))}
                        </ul>

                        {orders.links.length > 3 ? (
                            <nav aria-label="صفحه‌بندی سفارش‌ها" className="mt-6 flex flex-wrap items-center justify-center gap-2">
                                {orders.links.map((link, index) => (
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
                        ) : null}
                    </>
                )}
            </div>
        </ShopLayout>
    );
}
