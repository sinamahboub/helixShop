import { useState } from 'react';
import AdminLayout, { Pagination } from '../AdminLayout';
import EmptyState from '../../../Components/EmptyState';
import { faDate } from '../../../lib/format';

export default function AuditLogsIndex({ logs, actions, filters }) {
    const [action, setAction] = useState(filters.action ?? '');

    return (
        <AdminLayout title="گزارش‌های مدیریت">
            <form action="/admin/audit-logs" method="get" className="mt-6 flex flex-wrap items-end gap-3">
                <div>
                    <label htmlFor="audit-action" className="field-label">
                        نوع فعالیت
                    </label>
                    <select
                        id="audit-action"
                        name="action"
                        value={action}
                        onChange={(event) => setAction(event.target.value)}
                        className="input w-56"
                    >
                        <option value="">همه فعالیت‌ها</option>
                        {actions.map((value) => (
                            <option key={value} value={value}>
                                {value}
                            </option>
                        ))}
                    </select>
                </div>
                <button type="submit" className="btn btn-primary min-h-11 px-4">
                    فیلتر
                </button>
            </form>

            {logs.data.length === 0 ? (
                <div className="mt-6">
                    <EmptyState title="فعالیتی پیدا نشد" />
                </div>
            ) : (
                <>
                    <div className="mt-6 overflow-x-auto">
                        <table className="w-full min-w-[640px] border-collapse text-sm">
                            <thead>
                                <tr className="border-b border-line text-start text-muted">
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">فعالیت</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">مدیر</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">کاربر هدف</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">جزئیات</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">زمان</th>
                                </tr>
                            </thead>
                            <tbody>
                                {logs.data.map((log) => (
                                    <tr key={log.id} className="border-b border-line/60">
                                        <td className="px-3 py-3 font-bold" dir="ltr">{log.action}</td>
                                        <td className="px-3 py-3">{log.admin_name ?? '—'}</td>
                                        <td className="px-3 py-3">{log.target_name ?? '—'}</td>
                                        <td className="px-3 py-3">
                                            {log.details ? (
                                                <code className="block max-w-72 overflow-x-auto text-xs text-muted" dir="ltr">
                                                    {log.details}
                                                </code>
                                            ) : (
                                                '—'
                                            )}
                                        </td>
                                        <td className="px-3 py-3 text-muted">{faDate(log.created_at)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={logs.links} />
                </>
            )}
        </AdminLayout>
    );
}
