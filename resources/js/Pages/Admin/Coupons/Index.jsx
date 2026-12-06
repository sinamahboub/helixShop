import { Link, useForm } from '@inertiajs/react';
import AdminLayout, { Pagination } from '../AdminLayout';
import EmptyState from '../../../Components/EmptyState';
import { faDate, faNumber } from '../../../lib/format';

export default function CouponsIndex({ coupons }) {
    const { delete: destroy, processing } = useForm();

    function confirmDelete(coupon) {
        if (window.confirm(`کوپن «${coupon.code}» حذف شود؟`)) {
            destroy(`/admin/coupons/${coupon.id}`);
        }
    }

    return (
        <AdminLayout title="کوپن‌ها">
            <div className="mt-6 flex justify-end">
                <Link href="/admin/coupons/create" className="btn btn-primary min-h-11 px-4">
                    کوپن جدید
                </Link>
            </div>

            {coupons.data.length === 0 ? (
                <div className="mt-6">
                    <EmptyState title="کوپنی ساخته نشده است" actionHref="/admin/coupons/create" actionLabel="ساخت کوپن جدید" />
                </div>
            ) : (
                <>
                    <div className="mt-6 overflow-x-auto">
                        <table className="w-full min-w-[720px] border-collapse text-sm">
                            <thead>
                                <tr className="border-b border-line text-start text-muted">
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">کد</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">نوع</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">مقدار</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">استفاده‌شده / سقف</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">اعتبار تا</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">وضعیت</th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        <span className="sr-only">عملیات</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {coupons.data.map((coupon) => (
                                    <tr key={coupon.id} className="border-b border-line/60">
                                        <td className="px-3 py-3 font-bold" dir="ltr">
                                            {coupon.code}
                                        </td>
                                        <td className="px-3 py-3">{coupon.type === 'percent' ? 'درصدی' : 'مبلغ ثابت'}</td>
                                        <td className="px-3 py-3">
                                            {coupon.type === 'percent' ? `${faNumber(coupon.value)}٪` : faNumber(coupon.value)}
                                        </td>
                                        <td className="px-3 py-3">
                                            {faNumber(coupon.used_count)} / {coupon.usage_limit === null ? 'نامحدود' : faNumber(coupon.usage_limit)}
                                        </td>
                                        <td className="px-3 py-3 text-muted">
                                            {coupon.valid_until ? faDate(coupon.valid_until) : '—'}
                                        </td>
                                        <td className="px-3 py-3">
                                            <span className={`chip ${coupon.is_active ? 'chip-new' : ''}`}>
                                                {coupon.is_active ? 'فعال' : 'غیرفعال'}
                                            </span>
                                        </td>
                                        <td className="px-3 py-3">
                                            <div className="flex gap-2">
                                                <Link
                                                    href={`/admin/coupons/${coupon.id}/edit`}
                                                    className="btn btn-ghost min-h-11 px-3 text-[13px]"
                                                >
                                                    ویرایش
                                                </Link>
                                                <button
                                                    type="button"
                                                    onClick={() => confirmDelete(coupon)}
                                                    disabled={processing}
                                                    className="btn btn-danger-ghost min-h-11 px-3 text-[13px]"
                                                >
                                                    حذف
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <Pagination links={coupons.links} />
                </>
            )}
        </AdminLayout>
    );
}
