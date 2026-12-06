import { Link, useForm } from '@inertiajs/react';
import AdminLayout, { FieldError } from '../AdminLayout';

function toLocalInput(iso) {
    if (!iso) {
        return '';
    }
    // '2026-11-28T10:00:00.000Z' -> '2026-11-28T10:00' for datetime-local.
    return String(iso).slice(0, 16);
}

export default function CouponForm({ coupon }) {
    const editing = coupon !== null;
    const { data, setData, post, put, processing, errors } = useForm({
        code: coupon?.code ?? '',
        type: coupon?.type ?? 'percent',
        value: coupon?.value ?? '',
        min_order_amount: coupon?.min_order_amount ?? '',
        max_discount_amount: coupon?.max_discount_amount ?? '',
        usage_limit: coupon?.usage_limit ?? '',
        per_user_limit_mode: coupon?.per_user_limit_mode ?? 'none',
        per_user_limit_value: coupon?.per_user_limit_value ?? '',
        valid_from: toLocalInput(coupon?.valid_from),
        valid_until: toLocalInput(coupon?.valid_until),
        is_active: coupon?.is_active ?? true,
    });

    function submit(event) {
        event.preventDefault();
        if (editing) {
            put(`/admin/coupons/${coupon.id}`);
        } else {
            post('/admin/coupons');
        }
    }

    function numberField(name) {
        return {
            value: data[name],
            onChange: (event) => setData(name, event.target.value === '' ? '' : Number(event.target.value)),
        };
    }

    return (
        <AdminLayout title={editing ? `ویرایش کوپن ${coupon.code}` : 'کوپن جدید'}>
            <form onSubmit={submit} className="card mt-6 flex max-w-2xl flex-col gap-5 p-5">
                <div className="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label htmlFor="coupon-code" className="field-label">
                            کد کوپن *
                        </label>
                        <input
                            id="coupon-code"
                            type="text"
                            dir="ltr"
                            value={data.code}
                            onChange={(event) => setData('code', event.target.value)}
                            aria-invalid={Boolean(errors.code)}
                            className="input"
                        />
                        <FieldError message={errors.code} />
                    </div>
                    <div>
                        <label htmlFor="coupon-type" className="field-label">
                            نوع *
                        </label>
                        <select
                            id="coupon-type"
                            value={data.type}
                            onChange={(event) => setData('type', event.target.value)}
                            aria-invalid={Boolean(errors.type)}
                            className="input"
                        >
                            <option value="percent">درصدی</option>
                            <option value="fixed">مبلغ ثابت (تومان)</option>
                        </select>
                        <FieldError message={errors.type} />
                    </div>
                </div>

                <div>
                    <label htmlFor="coupon-value" className="field-label">
                        مقدار * {data.type === 'percent' ? '(۱ تا ۱۰۰)' : '(تومان)'}
                    </label>
                    <input
                        id="coupon-value"
                        type="number"
                        min="1"
                        step="1"
                        {...numberField('value')}
                        aria-invalid={Boolean(errors.value)}
                        className="input"
                    />
                    <FieldError message={errors.value} />
                </div>

                <div className="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label htmlFor="coupon-min" className="field-label">
                            حداقل مبلغ سفارش (تومان)
                        </label>
                        <input
                            id="coupon-min"
                            type="number"
                            min="0"
                            step="1"
                            {...numberField('min_order_amount')}
                            aria-invalid={Boolean(errors.min_order_amount)}
                            className="input"
                        />
                        <FieldError message={errors.min_order_amount} />
                    </div>
                    <div>
                        <label htmlFor="coupon-max" className="field-label">
                            سقف تخفیف (تومان)
                        </label>
                        <input
                            id="coupon-max"
                            type="number"
                            min="0"
                            step="1"
                            {...numberField('max_discount_amount')}
                            aria-invalid={Boolean(errors.max_discount_amount)}
                            className="input"
                        />
                        <FieldError message={errors.max_discount_amount} />
                    </div>
                </div>

                <div className="grid gap-5 sm:grid-cols-3">
                    <div>
                        <label htmlFor="coupon-usage-limit" className="field-label">
                            سقف دفعات استفاده
                        </label>
                        <input
                            id="coupon-usage-limit"
                            type="number"
                            min="1"
                            step="1"
                            {...numberField('usage_limit')}
                            aria-invalid={Boolean(errors.usage_limit)}
                            className="input"
                        />
                        <FieldError message={errors.usage_limit} />
                    </div>
                    <div>
                        <label htmlFor="coupon-per-user-mode" className="field-label">
                            محدودیت هر کاربر *
                        </label>
                        <select
                            id="coupon-per-user-mode"
                            value={data.per_user_limit_mode}
                            onChange={(event) => setData('per_user_limit_mode', event.target.value)}
                            aria-invalid={Boolean(errors.per_user_limit_mode)}
                            className="input"
                        >
                            <option value="none">بدون محدودیت</option>
                            <option value="once">یک بار</option>
                            <option value="limit">سقف مشخص</option>
                        </select>
                        <FieldError message={errors.per_user_limit_mode} />
                    </div>
                    <div>
                        <label htmlFor="coupon-per-user-value" className="field-label">
                            سقف هر کاربر
                        </label>
                        <input
                            id="coupon-per-user-value"
                            type="number"
                            min="0"
                            step="1"
                            {...numberField('per_user_limit_value')}
                            aria-invalid={Boolean(errors.per_user_limit_value)}
                            className="input"
                        />
                        <FieldError message={errors.per_user_limit_value} />
                    </div>
                </div>

                <div className="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label htmlFor="coupon-valid-from" className="field-label">
                            معتبر از
                        </label>
                        <input
                            id="coupon-valid-from"
                            type="datetime-local"
                            value={data.valid_from}
                            onChange={(event) => setData('valid_from', event.target.value)}
                            aria-invalid={Boolean(errors.valid_from)}
                            className="input"
                        />
                        <FieldError message={errors.valid_from} />
                    </div>
                    <div>
                        <label htmlFor="coupon-valid-until" className="field-label">
                            معتبر تا
                        </label>
                        <input
                            id="coupon-valid-until"
                            type="datetime-local"
                            value={data.valid_until}
                            onChange={(event) => setData('valid_until', event.target.value)}
                            aria-invalid={Boolean(errors.valid_until)}
                            className="input"
                        />
                        <FieldError message={errors.valid_until} />
                    </div>
                </div>

                <label className="flex items-center gap-2 text-sm font-semibold">
                    <input
                        type="checkbox"
                        checked={data.is_active}
                        onChange={(event) => setData('is_active', event.target.checked)}
                        className="h-5 w-5 accent-violet-600"
                    />
                    کوپن فعال است
                </label>
                <FieldError message={errors.is_active} />

                <div className="flex gap-3">
                    <button type="submit" disabled={processing} className="btn btn-primary min-h-11 px-5">
                        {processing ? 'در حال ذخیره…' : editing ? 'ذخیره تغییرات' : 'ساخت کوپن'}
                    </button>
                    <Link href="/admin/coupons" className="btn btn-ghost min-h-11 px-5">
                        انصراف
                    </Link>
                </div>
            </form>
        </AdminLayout>
    );
}
