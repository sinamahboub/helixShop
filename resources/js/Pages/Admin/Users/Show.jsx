import { Link, useForm, usePage } from '@inertiajs/react';
import AdminLayout, { FieldError } from '../AdminLayout';
import EmptyState from '../../../Components/EmptyState';
import { faDate, faDateTime, faNumber, faPrice } from '../../../lib/format';
import { ORDER_STATUS_LABELS, PAYMENT_STATUS_LABELS, StatusBadge } from '../../../Pages/Orders/Index';

export default function UserShow({ user, orders, audit_logs }) {
    const { props } = usePage();
    const currentUser = props.auth?.user ?? null;
    const { data, setData, patch, processing, errors } = useForm({
        role: user.role,
    });

    function changeRole(event) {
        event.preventDefault();
        if (window.confirm(`نقش «${user.name}» به «${data.role === 'admin' ? 'مدیر' : 'مشتری'}» تغییر کند؟`)) {
            patch(`/admin/users/${user.id}/role`);
        }
    }

    return (
        <AdminLayout title={user.name}>
            <div className="card mt-6 p-5">
                <dl className="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt className="text-muted">ایمیل</dt>
                        <dd dir="ltr" className="text-start font-bold">{user.email}</dd>
                    </div>
                    <div>
                        <dt className="text-muted">موبایل</dt>
                        <dd dir="ltr" className="text-start">{user.mobile ?? '—'}</dd>
                    </div>
                    <div>
                        <dt className="text-muted">نقش</dt>
                        <dd className="font-bold">{user.role === 'admin' ? 'مدیر' : 'مشتری'}</dd>
                    </div>
                    <div>
                        <dt className="text-muted">ایمیل تاییدشده</dt>
                        <dd>{user.email_verified_at ? faDateTime(user.email_verified_at) : 'خیر'}</dd>
                    </div>
                    <div>
                        <dt className="text-muted">عضویت</dt>
                        <dd>{faDateTime(user.created_at)}</dd>
                    </div>
                </dl>

                {currentUser?.id !== user.id ? (
                    <form onSubmit={changeRole} className="mt-5 flex flex-wrap items-end gap-3 border-t border-line pt-5">
                        <div>
                            <label htmlFor="user-role" className="field-label">
                                تغییر نقش
                            </label>
                            <select
                                id="user-role"
                                value={data.role}
                                onChange={(event) => setData('role', event.target.value)}
                                aria-invalid={Boolean(errors.role)}
                                className="input w-40"
                            >
                                <option value="customer">مشتری</option>
                                <option value="admin">مدیر</option>
                            </select>
                            <FieldError message={errors.role} />
                        </div>
                        <button type="submit" disabled={processing} className="btn btn-primary min-h-11 px-4">
                            {processing ? 'در حال ذخیره…' : 'تغییر نقش'}
                        </button>
                    </form>
                ) : (
                    <p className="mt-5 border-t border-line pt-5 text-sm text-muted">
                        مدیر نمی‌تواند نقش خودش را تغییر دهد.
                    </p>
                )}
            </div>

            <section aria-labelledby="user-orders-title" className="mt-8">
                <h2 id="user-orders-title" className="text-lg font-bold">
                    سفارش‌های کاربر
                </h2>
                {orders.length === 0 ? (
                    <div className="mt-4">
                        <EmptyState title="این کاربر سفارشی ندارد" />
                    </div>
                ) : (
                    <ul className="mt-4 flex flex-col gap-3">
                        {orders.map((order) => (
                            <li key={order.id} className="card flex flex-wrap items-center justify-between gap-3 p-4">
                                <Link href={`/admin/orders/${order.id}`} className="font-bold hover:text-teal">
                                    سفارش {order.order_number}
                                </Link>
                                <span className="text-sm text-muted">{faNumber(order.items_count)} قلم</span>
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

            <section aria-labelledby="user-logs-title" className="mt-8">
                <h2 id="user-logs-title" className="text-lg font-bold">
                    فعالیت‌های مدیریتی روی این کاربر
                </h2>
                {audit_logs.length === 0 ? (
                    <div className="mt-4">
                        <EmptyState title="فعالیتی روی این کاربر ثبت نشده است" />
                    </div>
                ) : (
                    <ul className="mt-4 flex flex-col gap-3">
                        {audit_logs.map((log) => (
                            <li key={log.id} className="card flex flex-wrap items-center justify-between gap-3 p-4 text-sm">
                                <span className="font-bold">{log.action}</span>
                                <span className="text-muted">مدیر: {log.admin_name ?? '—'}</span>
                                {log.details ? (
                                    <code className="max-w-full overflow-x-auto text-xs text-muted" dir="ltr">
                                        {log.details}
                                    </code>
                                ) : null}
                                <span className="text-xs text-muted">{faDate(log.created_at)}</span>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        </AdminLayout>
    );
}
