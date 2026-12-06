import { Link } from '@inertiajs/react';
import AdminLayout from './AdminLayout';
import EmptyState from '../../Components/EmptyState';
import { faDate, faNumber, faPrice } from '../../lib/format';
import { ORDER_STATUS_LABELS, PAYMENT_STATUS_LABELS, StatusBadge } from '../../Pages/Orders/Index';

export default function Dashboard({ stats, latest_orders, latest_logs }) {
    const cards = [
        { label: 'محصولات', value: stats.products_count },
        { label: 'محصولات فعال', value: stats.active_products_count },
        { label: 'سفارش‌ها', value: stats.orders_count },
        { label: 'کاربران', value: stats.users_count },
    ];

    return (
        <AdminLayout title="داشبورد">
            <div className="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
                {cards.map((card) => (
                    <div key={card.label} className="card p-4">
                        <p className="text-sm text-muted">{card.label}</p>
                        <p className="mt-1 text-2xl font-extrabold">{faNumber(card.value)}</p>
                    </div>
                ))}
            </div>

            <div className="card mt-6 p-4">
                <p className="text-sm text-muted">درآمد پرداخت‌شده</p>
                <p className="mt-1 text-2xl font-extrabold">{faPrice(stats.paid_revenue)}</p>
            </div>

            <section aria-labelledby="latest-orders-title" className="mt-8">
                <div className="flex items-center justify-between gap-4">
                    <h2 id="latest-orders-title" className="text-lg font-bold">
                        آخرین سفارش‌ها
                    </h2>
                    <Link href="/admin/orders" className="text-sm font-bold text-teal hover:text-teal-light">
                        مشاهده همه
                    </Link>
                </div>
                {latest_orders.length === 0 ? (
                    <div className="mt-4">
                        <EmptyState title="هنوز سفارشی ثبت نشده است" />
                    </div>
                ) : (
                    <ul className="mt-4 flex flex-col gap-3">
                        {latest_orders.map((order) => (
                            <li key={order.id} className="card flex flex-wrap items-center justify-between gap-3 p-4">
                                <Link href={`/admin/orders/${order.id}`} className="font-bold hover:text-teal">
                                    سفارش {order.order_number}
                                </Link>
                                <span className="text-sm text-muted">{order.user_name}</span>
                                <span className="font-bold">{faPrice(order.payable_amount)}</span>
                                <span className="flex gap-2">
                                    <StatusBadge value={order.order_status} labels={ORDER_STATUS_LABELS} />
                                    <StatusBadge
                                        value={order.payment_status}
                                        labels={PAYMENT_STATUS_LABELS}
                                        tone={order.payment_status === 'successful' ? 'success' : undefined}
                                    />
                                </span>
                                <span className="text-xs text-muted">{faDate(order.created_at)}</span>
                            </li>
                        ))}
                    </ul>
                )}
            </section>

            <section aria-labelledby="latest-logs-title" className="mt-8">
                <div className="flex items-center justify-between gap-4">
                    <h2 id="latest-logs-title" className="text-lg font-bold">
                        آخرین فعالیت‌های مدیران
                    </h2>
                    <Link href="/admin/audit-logs" className="text-sm font-bold text-teal hover:text-teal-light">
                        مشاهده همه
                    </Link>
                </div>
                {latest_logs.length === 0 ? (
                    <div className="mt-4">
                        <EmptyState title="هنوز فعالیتی ثبت نشده است" />
                    </div>
                ) : (
                    <ul className="mt-4 flex flex-col gap-3">
                        {latest_logs.map((log) => (
                            <li key={log.id} className="card flex flex-wrap items-center justify-between gap-3 p-4 text-sm">
                                <span className="font-bold">{log.action}</span>
                                <span className="text-muted">
                                    {log.admin_name ?? '—'}
                                    {log.target_name ? ` ← ${log.target_name}` : ''}
                                </span>
                                <span className="text-xs text-muted">{faDate(log.created_at)}</span>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        </AdminLayout>
    );
}
