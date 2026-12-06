import { Head, Link, useForm } from '@inertiajs/react';
import ShopLayout from '../../Layouts/ShopLayout';
import { faPrice } from '../../lib/format';

function Field({ id, label, required, error, children }) {
    return (
        <div>
            <label htmlFor={id} className="field-label">
                {label}
                {required ? ' (اجباری)' : ''}
            </label>
            {children}
            {error ? (
                <p className="field-error" role="alert">
                    {error}
                </p>
            ) : null}
        </div>
    );
}

export default function CheckoutIndex({ items, subtotal, coupon, discount, payable, customer }) {
    const { data, setData, post, processing, errors } = useForm({
        name: customer.name ?? '',
        email: customer.email ?? '',
        mobile: customer.mobile ?? '',
        address: '',
        notes: '',
    });

    function submit(event) {
        event.preventDefault();
        post('/checkout');
    }

    return (
        <ShopLayout>
            <Head title="تسویه — helixShop" />
            <div className="wrap">
                <h1 className="mt-6 text-2xl font-extrabold sm:text-[28px]">تسویه</h1>
                <p className="mt-2 text-sm text-muted">سفارش شما ۱۵ دقیقه برای پرداخت رزرو می‌شود.</p>

                {errors.checkout ? (
                    <p role="alert" className="mt-4 rounded-xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm font-semibold text-danger">
                        {errors.checkout}
                    </p>
                ) : null}

                <div className="mt-6 grid gap-6 lg:grid-cols-[1fr_320px]">
                    <div className="card p-5 sm:p-6">
                        <h2 className="text-base font-bold">مشخصات سفارش</h2>
                        <form onSubmit={submit} className="mt-5 flex flex-col gap-4" noValidate>
                            <Field id="checkout-name" label="نام و نام خانوادگی" required error={errors.name}>
                                <input
                                    id="checkout-name"
                                    type="text"
                                    autoComplete="name"
                                    value={data.name}
                                    onChange={(event) => setData('name', event.target.value)}
                                    aria-invalid={!!errors.name}
                                    className="input"
                                />
                            </Field>
                            <Field id="checkout-email" label="ایمیل" error={errors.email}>
                                <input
                                    id="checkout-email"
                                    type="email"
                                    autoComplete="email"
                                    spellCheck={false}
                                    value={data.email}
                                    onChange={(event) => setData('email', event.target.value)}
                                    aria-invalid={!!errors.email}
                                    className="input"
                                />
                            </Field>
                            <Field id="checkout-mobile" label="موبایل" required error={errors.mobile}>
                                <input
                                    id="checkout-mobile"
                                    type="tel"
                                    autoComplete="tel"
                                    value={data.mobile}
                                    onChange={(event) => setData('mobile', event.target.value)}
                                    aria-invalid={!!errors.mobile}
                                    className="input"
                                />
                            </Field>
                            <Field id="checkout-address" label="آدرس" error={errors.address}>
                                <textarea
                                    id="checkout-address"
                                    autoComplete="street-address"
                                    rows={2}
                                    value={data.address}
                                    onChange={(event) => setData('address', event.target.value)}
                                    aria-invalid={!!errors.address}
                                    className="input min-h-20 py-3"
                                />
                            </Field>
                            <Field id="checkout-notes" label="توضیحات" error={errors.notes}>
                                <textarea
                                    rows={2}
                                    id="checkout-notes"
                                    value={data.notes}
                                    onChange={(event) => setData('notes', event.target.value)}
                                    aria-invalid={!!errors.notes}
                                    className="input min-h-20 py-3"
                                />
                            </Field>
                            <button type="submit" disabled={processing} aria-busy={processing} className="btn btn-primary mt-2 w-full">
                                {processing ? 'در حال ثبت سفارش…' : 'ثبت سفارش و پرداخت'}
                            </button>
                        </form>
                    </div>

                    <aside className="panel h-fit p-5 lg:sticky lg:top-[100px]">
                        <h2 className="text-base font-bold">اقلام سفارش</h2>
                        <ul className="mt-4 flex flex-col gap-3">
                            {items.map((item) => (
                                <li key={item.product_id} className="flex items-start justify-between gap-3 text-sm">
                                    <span className="min-w-0">
                                        <span className="block truncate font-semibold">{item.title}</span>
                                        <span className="text-muted">
                                            {faPrice(item.unit_price)} × {item.quantity}
                                        </span>
                                    </span>
                                    <span className="shrink-0 font-bold">{faPrice(item.total)}</span>
                                </li>
                            ))}
                        </ul>
                        <dl className="mt-4 flex flex-col gap-2 border-t border-line pt-4 text-sm">
                            <div className="flex justify-between">
                                <dt className="text-muted">جمع اقلام</dt>
                                <dd className="font-bold">{faPrice(subtotal)}</dd>
                            </div>
                            {coupon ? (
                                <div className="flex justify-between">
                                    <dt className="text-muted">کوپن {coupon.code}</dt>
                                    <dd className="font-bold text-success">− {faPrice(discount)}</dd>
                                </div>
                            ) : null}
                            <div className="flex justify-between border-t border-line pt-2 text-base">
                                <dt className="font-bold">مبلغ قابل پرداخت</dt>
                                <dd className="font-extrabold">{faPrice(payable)}</dd>
                            </div>
                        </dl>
                        <Link href="/cart" className="mt-4 block text-center text-sm font-bold text-teal hover:text-teal-light">
                            بازگشت به سبد خرید
                        </Link>
                    </aside>
                </div>
            </div>
        </ShopLayout>
    );
}
