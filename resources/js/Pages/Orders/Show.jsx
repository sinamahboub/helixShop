import { Head, Link, router, usePage } from '@inertiajs/react';
import ShopLayout from '../../Layouts/ShopLayout';
import { faDateTime, faNumber, faPrice } from '../../lib/format';
import { ORDER_STATUS_LABELS, PAYMENT_STATUS_LABELS, StatusBadge } from './Index';

function DownloadButton({ enrollment }) {
    const { csrf } = usePage().props;

    if (!enrollment.can_download || !enrollment.has_file) {
        return (
            <span className="text-xs text-muted">
                {enrollment.has_file ? `دانلودها تمام شده است (${faNumber(enrollment.download_count)} از ۵)` : 'فایل این دوره هنوز مشخص نشده است'}
            </span>
        );
    }

    return (
        <form method="POST" action={`/downloads/enrollments/${enrollment.id}`} className="flex flex-wrap items-center gap-2">
            <input type="hidden" name="_token" value={csrf} />
            <button type="submit" className="btn btn-primary min-h-11 px-4 text-[13px]">
                دانلود فایل دوره
            </button>
            <span className="text-xs text-muted">
                {faNumber(enrollment.remaining_downloads)} دانلود باقی مانده است
            </span>
        </form>
    );
}

export default function OrderShow({ order, enrollments }) {
    const { errors } = usePage().props;

    const canRetry =
        ['unpaid', 'pending', 'failed'].includes(order.payment_status) &&
        order.order_status !== 'cancelled' &&
        !(order.inventory_status === 'reserved' && order.inventory_reserved_until && new Date(order.inventory_reserved_until) < new Date());

    function retryPayment() {
        router.post(`/orders/${order.id}/pay`);
    }

    return (
        <ShopLayout>
            <Head title={`سفارش ${order.order_number} — helixShop`} />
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
                            <Link href="/orders" className="hover:text-teal">
                                سفارش‌های من
                            </Link>
                        </li>
                        <li aria-hidden="true">‹</li>
                        <li aria-current="page" className="font-semibold text-ink">
                            سفارش {order.order_number}
                        </li>
                    </ol>
                </nav>

                <div className="mt-4 flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-extrabold sm:text-[28px]">سفارش {order.order_number}</h1>
                    <div className="flex flex-wrap gap-2">
                        <StatusBadge value={order.order_status} labels={ORDER_STATUS_LABELS} />
                        <StatusBadge
                            value={order.payment_status}
                            labels={PAYMENT_STATUS_LABELS}
                            tone={order.payment_status === 'successful' ? 'success' : undefined}
                        />
                    </div>
                </div>
                <p className="mt-2 text-sm text-muted">ثبت‌شده در {faDateTime(order.created_at)}</p>

                {errors.payment ? (
                    <p role="alert" className="mt-4 rounded-xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm font-semibold text-danger">
                        {errors.payment}
                    </p>
                ) : null}

                <div className="mt-6 grid gap-6 lg:grid-cols-[1fr_320px]">
                    <div className="flex flex-col gap-6">
                        <section className="card p-5" aria-labelledby="items-title">
                            <h2 id="items-title" className="text-base font-bold">اقلام سفارش</h2>
                            <ul className="mt-4 flex flex-col gap-3">
                                {order.items.map((item) => (
                                    <li key={item.id} className="flex items-start justify-between gap-3 border-b border-line/50 pb-3 text-sm last:border-0 last:pb-0">
                                        <span className="min-w-0">
                                            <span className="block truncate font-semibold">{item.product_title}</span>
                                            <span className="text-muted">
                                                {faPrice(item.unit_price)} × {faNumber(item.quantity)}
                                            </span>
                                        </span>
                                        <span className="shrink-0 font-bold">{faPrice(item.total_price)}</span>
                                    </li>
                                ))}
                            </ul>
                            <dl className="mt-4 flex flex-col gap-2 border-t border-line pt-4 text-sm">
                                <div className="flex justify-between">
                                    <dt className="text-muted">جمع اقلام</dt>
                                    <dd className="font-bold">{faPrice(order.total_amount)}</dd>
                                </div>
                                {order.discount_amount > 0 ? (
                                    <div className="flex justify-between">
                                        <dt className="text-muted">تخفیف{order.coupon ? ` (${order.coupon.code})` : ''}</dt>
                                        <dd className="font-bold text-success">− {faPrice(order.discount_amount)}</dd>
                                    </div>
                                ) : null}
                                <div className="flex justify-between border-t border-line pt-2 text-base">
                                    <dt className="font-bold">مبلغ قابل پرداخت</dt>
                                    <dd className="font-extrabold">{faPrice(order.payable_amount)}</dd>
                                </div>
                            </dl>
                        </section>

                        {enrollments.length > 0 ? (
                            <section className="card p-5" aria-labelledby="downloads-title">
                                <h2 id="downloads-title" className="text-base font-bold">دوره‌های این سفارش</h2>
                                <ul className="mt-4 flex flex-col gap-4">
                                    {enrollments.map((enrollment) => (
                                        <li key={enrollment.id} className="flex flex-col gap-2 border-b border-line/50 pb-4 last:border-0 last:pb-0">
                                            <Link
                                                href={`/courses/${enrollment.product_slug}`}
                                                className="text-sm font-bold hover:text-teal"
                                            >
                                                {enrollment.product_title}
                                            </Link>
                                            <DownloadButton enrollment={enrollment} />
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        ) : null}

                        {order.transactions.length > 0 ? (
                            <section className="card p-5" aria-labelledby="transactions-title">
                                <h2 id="transactions-title" className="text-base font-bold">تراکنش‌ها</h2>
                                <ul className="mt-4 flex flex-col gap-3">
                                    {order.transactions.map((transaction) => (
                                        <li key={transaction.id} className="flex flex-wrap items-center justify-between gap-2 text-sm">
                                            <span>
                                                <span className="font-semibold">{faPrice(transaction.amount)}</span>
                                                {transaction.ref_id ? (
                                                    <span className="text-muted"> — کد پیگیری {transaction.ref_id}</span>
                                                ) : null}
                                            </span>
                                            <StatusBadge value={transaction.payment_status} labels={PAYMENT_STATUS_LABELS} />
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        ) : null}

                        {order.status_logs.length > 0 ? (
                            <section className="card p-5" aria-labelledby="history-title">
                                <h2 id="history-title" className="text-base font-bold">تاریخچه سفارش</h2>
                                <ol className="mt-4 flex flex-col gap-3">
                                    {order.status_logs.map((log) => (
                                        <li key={log.id} className="text-sm">
                                            <span className="font-semibold">
                                                {ORDER_STATUS_LABELS[log.from_status] ?? log.from_status} ←{' '}
                                                {ORDER_STATUS_LABELS[log.to_status] ?? log.to_status}
                                            </span>
                                            {log.note ? <span className="text-muted"> — {log.note}</span> : null}
                                            <span className="block text-xs text-muted">{faDateTime(log.created_at)}</span>
                                        </li>
                                    ))}
                                </ol>
                            </section>
                        ) : null}
                    </div>

                    <aside className="panel h-fit p-5 lg:sticky lg:top-[100px]">
                        <h2 className="text-base font-bold">مشخصات سفارش</h2>
                        <dl className="mt-4 flex flex-col gap-2 text-sm">
                            <div className="flex justify-between gap-3">
                                <dt className="text-muted">نام</dt>
                                <dd className="font-semibold">{order.user_name}</dd>
                            </div>
                            {order.user_email ? (
                                <div className="flex justify-between gap-3">
                                    <dt className="text-muted">ایمیل</dt>
                                    <dd className="font-semibold" dir="ltr">
                                        {order.user_email}
                                    </dd>
                                </div>
                            ) : null}
                            <div className="flex justify-between gap-3">
                                <dt className="text-muted">موبایل</dt>
                                <dd className="font-semibold" dir="ltr">
                                    {order.user_mobile}
                                </dd>
                            </div>
                            {order.address ? (
                                <div className="flex justify-between gap-3">
                                    <dt className="text-muted">آدرس</dt>
                                    <dd className="max-w-48 text-end font-semibold">{order.address}</dd>
                                </div>
                            ) : null}
                            {order.notes ? (
                                <div className="flex justify-between gap-3">
                                    <dt className="text-muted">توضیحات</dt>
                                    <dd className="max-w-48 text-end font-semibold">{order.notes}</dd>
                                </div>
                            ) : null}
                            {order.paid_at ? (
                                <div className="flex justify-between gap-3">
                                    <dt className="text-muted">پرداخت‌شده در</dt>
                                    <dd className="font-semibold">{faDateTime(order.paid_at)}</dd>
                                </div>
                            ) : null}
                            {order.inventory_reserved_until ? (
                                <div className="flex justify-between gap-3">
                                    <dt className="text-muted">مهلت پرداخت تا</dt>
                                    <dd className="font-semibold">{faDateTime(order.inventory_reserved_until)}</dd>
                                </div>
                            ) : null}
                        </dl>
                        {canRetry ? (
                            <button type="button" onClick={retryPayment} className="btn btn-primary mt-5 w-full">
                                پرداخت دوباره
                            </button>
                        ) : null}
                        <Link href="/orders" className="mt-4 block text-center text-sm font-bold text-teal hover:text-teal-light">
                            بازگشت به سفارش‌ها
                        </Link>
                    </aside>
                </div>
            </div>
        </ShopLayout>
    );
}
