import { Link } from '@inertiajs/react';
import { useState } from 'react';
import AdminLayout, { Pagination } from '../AdminLayout';
import EmptyState from '../../../Components/EmptyState';
import { faDate, faNumber } from '../../../lib/format';

const ROLE_LABELS = {
    customer: 'مشتری',
    admin: 'مدیر',
};

export default function UsersIndex({ users, filters }) {
    const [search, setSearch] = useState(filters.q ?? '');
    const [role, setRole] = useState(filters.role ?? '');

    return (
        <AdminLayout title="کاربران">
            <form action="/admin/users" method="get" className="mt-6 flex flex-wrap items-end gap-3">
                <div>
                    <label htmlFor="users-q" className="field-label">
                        جستجو (نام یا ایمیل)
                    </label>
                    <input
                        id="users-q"
                        name="q"
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="نام یا ایمیل…"
                        className="input w-64"
                    />
                </div>
                <div>
                    <label htmlFor="users-role" className="field-label">
                        نقش
                    </label>
                    <select
                        id="users-role"
                        name="role"
                        value={role}
                        onChange={(event) => setRole(event.target.value)}
                        className="input w-36"
                    >
                        <option value="">همه</option>
                        <option value="customer">مشتری</option>
                        <option value="admin">مدیر</option>
                    </select>
                </div>
                <button type="submit" className="btn btn-primary min-h-11 px-4">
                    فیلتر
                </button>
            </form>

            {users.data.length === 0 ? (
                <div className="mt-6">
                    <EmptyState title="کاربری پیدا نشد" />
                </div>
            ) : (
                <>
                    <div className="mt-6 overflow-x-auto">
                        <table className="w-full min-w-[680px] border-collapse text-sm">
                            <thead>
                                <tr className="border-b border-line text-start text-muted">
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">نام</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">ایمیل</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">موبایل</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">نقش</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">سفارش‌ها</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">ایمیل تاییدشده</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">عضویت</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        <span className="sr-only">عملیات</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {users.data.map((user) => (
                                    <tr key={user.id} className="border-b border-line/60">
                                        <td className="px-3 py-3 font-bold">{user.name}</td>
                                        <td className="px-3 py-3" dir="ltr">{user.email}</td>
                                        <td className="px-3 py-3" dir="ltr">{user.mobile ?? '—'}</td>
                                        <td className="px-3 py-3">
                                            <span className={`chip ${user.role === 'admin' ? 'chip-new' : ''}`}>
                                                {ROLE_LABELS[user.role] ?? user.role}
                                            </span>
                                        </td>
                                        <td className="px-3 py-3">{faNumber(user.orders_count)}</td>
                                        <td className="px-3 py-3">{user.email_verified_at ? 'بله' : 'خیر'}</td>
                                        <td className="px-3 py-3 text-muted">{faDate(user.created_at)}</td>
                                        <td className="px-3 py-3">
                                            <Link href={`/admin/users/${user.id}`} className="btn btn-ghost min-h-11 px-3 text-[13px]">
                                                مشاهده
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={users.links} />
                </>
            )}
        </AdminLayout>
    );
}
