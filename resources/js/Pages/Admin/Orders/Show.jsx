import { Link, useForm } from '@inertiajs/react';
import AdminLayout from '../AdminLayout';
import EmptyState from '../../../Components/EmptyState';
import { faDate, faDateTime, faNumber, faPrice } from '../../../lib/format';
import { ORDER_STATUS_LABELS, PAYMENT_STATUS_LABELS, StatusBadge } from '../../../Pages/Orders/Index';

function Section({ title, children }) {
    return (
        <section aria-label={title} className="card mt-6 p-5">
            <h2 className="text-lg font-bold">{title}</h2>
            <div className="mt-4">{children}</div>
        </section>
    );
}

export default function OrderShow({ order, items, transactions, status_logs, reconciliation_events }) {
    const { patch, processing } = useForm();

    function confirmCancel() {
        if (window.confirm(`سفارش ${order.order_number} لغو شود؟`)) {
            patch(`/admin/orders/${order.id}/cancel`);
        }
    }

    const canCancel = order.payment_status !== 'successful' && order.order_status !== 'cancelled';

    return (
        <AdminLayout title={`سفارش ${order.order_number}`}>
            <div className="card mt-6 flex flex-wrap items-center gap-3 p-5">
                <StatusBadge value={order.order_status} labels={ORDER_STATUS_LABELS} />
                <StatusBadge
                    value={order.payment_status}
                    labels={PAYMENT_STATUS_LABELS}
                    tone={order.payment_status === 'successful' ? 'success' : undefined}
                />
                <span className="ms-auto text-sm text-muted">{faDateTime(order.created_at)}</span>
                {canCancel ? (
                    <button type="button" onClick={confirmCancel} disabled={processing} className="btn btn-danger-ghost min-h-11 px-4">
                        لغو سفارش
                    </button>
                ) : null}
            </div>

            <Section title="مشتری">
                <dl className="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt className="text-muted">نام</dt>
                        <dd className="font-bold">
                            {order.user_id ? <Link href={`/admin/users/${order.user_id}`} className="hover:text-teal">{order.user_name}</Link> : order.user_name}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-muted">ایمیل</dt>
                        <dd dir="ltr" className="text-start">{order.user_email}</dd>
                    </div>
                    <div>
                        <dt className="text-muted">موبایل</dt>
                        <dd dir="ltr" className="text-start">{order.user_mobile ?? '—'}</dd>
                    </div>
                    <div>
                        <dt className="text-muted">آدرس</dt>
                        <dd>{order.address ?? '—'}</dd>
                    </div>
                </dl>
            </Section>

            <Section title="مبالغ">
                <dl className="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt className="text-muted">جمع کل</dt>
                        <dd className="font-bold">{faPrice(order.total_amount)}</dd>
                    </div>
                    <div>
                        <dt className="text-muted">تخفیف</dt>
                        <dd className="font-bold">{faPrice(order.discount_amount)}</dd>
                    </div>
                    <div>
                        <dt className="text-muted">مبلغ قابل پرداخت</dt>
                        <dd className="font-bold">{faPrice(order.payable_amount)}</dd>
                    </div>
                    <div>
                        <dt className="text-muted">کوپن</dt>
                        <dd className="font-bold" dir="ltr">{order.coupon_code ?? '—'}</dd>
                    </div>
                    <div>
                        <dt className="text-muted">وضعیت موجودی</dt>
                        <dd>{order.inventory_status ?? '—'}</dd>
                    </div>
                    <div>
                        <dt className="text-muted">زمان پرداخت</dt>
                        <dd>{order.paid_at ? faDateTime(order.paid_at) : '—'}</dd>
                    </div>
                    <div>
                        <dt className="text-muted">وضعیت تطبیق</dt>
                        <dd>{order.reconciliation_status ?? '—'}</dd>
                    </div>
                    <div>
                        <dt className="text-muted">یادداشت تطبیق</dt>
                        <dd>{order.reconciliation_note ?? '—'}</dd>
                    </div>
                </dl>
            </Section>

            <Section title="اقلام سفارش">
                {items.length === 0 ? (
                    <EmptyState title="این سفارش قلمی ندارد" />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[560px] border-collapse text-sm">
                            <thead>
                                <tr className="border-b border-line text-start text-muted">
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">محصول</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">تعداد</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">قیمت واحد</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">جمع</th>
                                </tr>
                            </thead>
                            <tbody>
                                {items.map((item) => (
                                    <tr key={item.id} className="border-b border-line/60">
                                        <td className="px-3 py-3 font-bold">
                                            {item.product_id ? (
                                                <Link href={`/admin/products/${item.product_id}/edit`} className="hover:text-teal">
                                                    {item.product_title}
                                                </Link>
                                            ) : (
                                                item.product_title
                                            )}
                                        </td>
                                        <td className="px-3 py-3">{faNumber(item.quantity)}</td>
                                        <td className="px-3 py-3">{faPrice(item.unit_price)}</td>
                                        <td className="px-3 py-3 font-bold">{faPrice(item.total_price)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </Section>

            <Section title="تراکنش‌های پرداخت">
                {transactions.length === 0 ? (
                    <EmptyState title="تراکنشی برای این سفارش ثبت نشده است" />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[640px] border-collapse text-sm">
                            <thead>
                                <tr className="border-b border-line text-start text-muted">
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">درگاه</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">Authority</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">مبلغ</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">Ref ID</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">وضعیت درخواست</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">وضعیت پرداخت</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">تاییدشده</th>
                                </tr>
                            </thead>
                            <tbody>
                                {transactions.map((transaction) => (
                                    <tr key={transaction.id} className="border-b border-line/60">
                                        <td className="px-3 py-3">{transaction.gateway}</td>
                                        <td className="px-3 py-3" dir="ltr">{transaction.authority ?? '—'}</td>
                                        <td className="px-3 py-3">{faPrice(transaction.amount)}</td>
                                        <td className="px-3 py-3" dir="ltr">{transaction.ref_id ?? '—'}</td>
                                        <td className="px-3 py-3">{transaction.request_status}</td>
                                        <td className="px-3 py-3">{transaction.payment_status}</td>
                                        <td className="px-3 py-3 text-muted">
                                            {transaction.verified_at ? faDateTime(transaction.verified_at) : '—'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </Section>

            <Section title="تاریخچه وضعیت">
                {status_logs.length === 0 ? (
                    <EmptyState title="تغییر وضعیتی ثبت نشده است" />
                ) : (
                    <ul className="flex flex-col gap-3 text-sm">
                        {status_logs.map((log) => (
                            <li key={log.id} className="flex flex-wrap items-center gap-3 border-b border-line/60 pb-3 last:border-0 last:pb-0">
                                <span>
                                    {ORDER_STATUS_LABELS[log.from_status] ?? log.from_status ?? '—'} ←{' '}
                                    {ORDER_STATUS_LABELS[log.to_status] ?? log.to_status}
                                </span>
                                <span className="text-muted">{log.note ?? ''}</span>
                                <span className="text-muted">
                                    {log.actor_type === 'admin' ? `مدیر: ${log.admin_name ?? '—'}` : log.actor_type}
                                </span>
                                <span className="ms-auto text-xs text-muted">{faDate(log.created_at)}</span>
                            </li>
                        ))}
                    </ul>
                )}
            </Section>

            <Section title="رویدادهای تطبیق">
                {reconciliation_events.length === 0 ? (
                    <EmptyState title="رویداد تطبیقی ثبت نشده است" />
                ) : (
                    <ul className="flex flex-col gap-3 text-sm">
                        {reconciliation_events.map((event) => (
                            <li key={event.id} className="flex flex-wrap items-center gap-3 border-b border-line/60 pb-3 last:border-0 last:pb-0">
                                <span className="font-bold">{event.event_type}</span>
                                <span className="text-muted">{event.reason ?? ''}</span>
                                <span className="text-muted">{event.decision ?? ''}</span>
                                <span className="text-muted">
                                    {event.actor_type === 'admin' ? `مدیر: ${event.admin_name ?? '—'}` : event.actor_type}
                                </span>
                                <span className="ms-auto text-xs text-muted">{faDate(event.created_at)}</span>
                            </li>
                        ))}
                    </ul>
                )}
            </Section>
        </AdminLayout>
    );
}
