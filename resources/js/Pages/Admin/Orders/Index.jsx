import { Link } from '@inertiajs/react';
import { useState } from 'react';
import AdminLayout, { Pagination } from '../AdminLayout';
import EmptyState from '../../../Components/EmptyState';
import { faDate, faPrice } from '../../../lib/format';
import { ORDER_STATUS_LABELS, PAYMENT_STATUS_LABELS, StatusBadge } from '../../../Pages/Orders/Index';

export default function OrdersIndex({ orders, filters }) {
    const [search, setSearch] = useState(filters.q ?? '');
    const [orderStatus, setOrderStatus] = useState(filters.order_status ?? '');
    const [paymentStatus, setPaymentStatus] = useState(filters.payment_status ?? '');

    return (
        <AdminLayout title="سفارش‌ها">
            <form action="/admin/orders" method="get" className="mt-6 flex flex-wrap items-end gap-3">
                <div>
                    <label htmlFor="orders-q" className="field-label">
                        جستجو (شماره سفارش یا ایمیل)
                    </label>
                    <input
                        id="orders-q"
                        name="q"
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="شماره سفارش یا ایمیل…"
                        className="input w-64"
                    />
                </div>
                <div>
                    <label htmlFor="orders-status" className="field-label">
                        وضعیت سفارش
                    </label>
                    <select
                        id="orders-status"
                        name="order_status"
                        value={orderStatus}
                        onChange={(event) => setOrderStatus(event.target.value)}
                        className="input w-40"
                    >
                        <option value="">همه</option>
                        {Object.entries(ORDER_STATUS_LABELS).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </select>
                </div>
                <div>
                    <label htmlFor="orders-payment" className="field-label">
                        وضعیت پرداخت
                    </label>
                    <select
                        id="orders-payment"
                        name="payment_status"
                        value={paymentStatus}
                        onChange={(event) => setPaymentStatus(event.target.value)}
                        className="input w-40"
                    >
                        <option value="">همه</option>
                        {Object.entries(PAYMENT_STATUS_LABELS).map(([value, label]) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </select>
                </div>
                <button type="submit" className="btn btn-primary min-h-11 px-4">
                    فیلتر
                </button>
            </form>

            {orders.data.length === 0 ? (
                <div className="mt-6">
                    <EmptyState title="سفارشی پیدا نشد" />
                </div>
            ) : (
                <>
                    <div className="mt-6 overflow-x-auto">
                        <table className="w-full min-w-[720px] border-collapse text-sm">
                            <thead>
                                <tr className="border-b border-line text-start text-muted">
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        سفارش
                                    </th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        مشتری
                                    </th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        مبلغ قابل پرداخت
                                    </th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        وضعیت سفارش
                                    </th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        وضعیت پرداخت
                                    </th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        تاریخ
                                    </th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        <span className="sr-only">عملیات</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {orders.data.map((order) => (
                                    <tr key={order.id} className="border-b border-line/60">
                                        <td className="px-3 py-3 font-bold" dir="ltr">
                                            {order.order_number}
                                        </td>
                                        <td className="px-3 py-3">
                                            {order.user_name}
                                            <span className="block text-xs text-muted" dir="ltr">
                                                {order.user_email}
                                            </span>
                                        </td>
                                        <td className="px-3 py-3 font-bold">{faPrice(order.payable_amount)}</td>
                                        <td className="px-3 py-3">
                                            <StatusBadge value={order.order_status} labels={ORDER_STATUS_LABELS} />
                                        </td>
                                        <td className="px-3 py-3">
                                            <StatusBadge
                                                value={order.payment_status}
                                                labels={PAYMENT_STATUS_LABELS}
                                                tone={order.payment_status === 'successful' ? 'success' : undefined}
                                            />
                                        </td>
                                        <td className="px-3 py-3 text-muted">{faDate(order.created_at)}</td>
                                        <td className="px-3 py-3">
                                            <Link href={`/admin/orders/${order.id}`} className="btn btn-ghost min-h-11 px-3 text-[13px]">
                                                مشاهده
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={orders.links} />
                </>
            )}
        </AdminLayout>
    );
}
