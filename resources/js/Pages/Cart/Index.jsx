import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import EmptyState from '../../Components/EmptyState';
import ShopLayout from '../../Layouts/ShopLayout';
import { faNumber, faPrice } from '../../lib/format';

function CartRow({ item }) {
    const { errors } = usePage().props;

    function setQuantity(quantity) {
        router.patch(`/cart/${item.product_id}`, { quantity }, { preserveScroll: true });
    }

    function remove() {
        if (window.confirm('این دوره از سبد خرید حذف شود؟')) {
            router.delete(`/cart/${item.product_id}`, { preserveScroll: true });
        }
    }

    return (
        <li className="card flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
            <div className="min-w-0 flex-1">
                <h2 className="truncate text-sm font-bold">
                    <Link href={`/courses/${item.slug}`} className="hover:text-teal">
                        {item.title}
                    </Link>
                </h2>
                <p className="mt-1 text-sm text-muted">{faPrice(item.unit_price)}</p>
                {errors.cart ? (
                    <p className="field-error" role="alert">
                        {errors.cart}
                    </p>
                ) : null}
            </div>
            <div className="flex items-center gap-2">
                <button
                    type="button"
                    onClick={() => setQuantity(item.quantity - 1)}
                    aria-label="کم کردن تعداد"
                    className="flex h-11 w-11 items-center justify-center rounded-xl border border-line text-lg hover:border-violet"
                >
                    −
                </button>
                <span aria-live="polite" className="w-8 text-center text-sm font-bold">
                    {faNumber(item.quantity)}
                </span>
                <button
                    type="button"
                    onClick={() => setQuantity(item.quantity + 1)}
                    aria-label="زیاد کردن تعداد"
                    className="flex h-11 w-11 items-center justify-center rounded-xl border border-line text-lg hover:border-violet"
                >
                    +
                </button>
            </div>
            <p className="text-base font-bold sm:w-32 sm:text-end">{faPrice(item.total)}</p>
            <button type="button" onClick={remove} className="btn btn-danger-ghost min-h-11 self-start px-4 text-[13px] sm:self-center">
                حذف
            </button>
        </li>
    );
}

export default function CartIndex({ items, subtotal, coupon, discount, payable }) {
    const { data, setData, post, processing, errors } = useForm({ code: '' });

    function applyCoupon(event) {
        event.preventDefault();
        post('/cart/coupon', { preserveScroll: true });
    }

    function removeCoupon() {
        router.delete('/cart/coupon', { preserveScroll: true });
    }

    return (
        <ShopLayout>
            <Head title="سبد خرید — helixShop" />
            <div className="wrap">
                <h1 className="mt-6 text-2xl font-extrabold sm:text-[28px]">سبد خرید</h1>

                {items.length === 0 ? (
                    <div className="mt-6">
                        <EmptyState title="سبد خرید خالی است" actionHref="/courses" actionLabel="مشاهده دوره‌ها" />
                    </div>
                ) : (
                    <div className="mt-6 grid gap-6 lg:grid-cols-[1fr_320px]">
                        <ul className="flex flex-col gap-4">
                            {items.map((item) => (
                                <CartRow key={item.product_id} item={item} />
                            ))}
                        </ul>

                        <aside className="panel h-fit p-5 lg:sticky lg:top-[100px]">
                            <h2 className="text-base font-bold">خلاصه سفارش</h2>
                            <dl className="mt-4 flex flex-col gap-2 text-sm">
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

                            {coupon ? (
                                <button type="button" onClick={removeCoupon} className="btn btn-danger-ghost mt-4 min-h-11 w-full text-[13px]">
                                    حذف کوپن {coupon.code}
                                </button>
                            ) : (
                                <form onSubmit={applyCoupon} className="mt-4">
                                    <label htmlFor="coupon-code" className="field-label">
                                        کد کوپن
                                    </label>
                                    <div className="flex gap-2">
                                        <input
                                            id="coupon-code"
                                            type="text"
                                            autoComplete="off"
                                            spellCheck={false}
                                            value={data.code}
                                            onChange={(event) => setData('code', event.target.value)}
                                            aria-invalid={!!errors.coupon}
                                            className="input min-w-0 flex-1"
                                        />
                                        <button type="submit" disabled={processing} className="btn btn-ghost shrink-0 px-4 text-[13px]">
                                            اعمال
                                        </button>
                                    </div>
                                    {errors.coupon ? (
                                        <p className="field-error" role="alert">
                                            {errors.coupon}
                                        </p>
                                    ) : null}
                                </form>
                            )}

                            <Link href="/checkout" className="btn btn-primary mt-5 w-full">
                                ادامه به تسویه
                            </Link>
                        </aside>
                    </div>
                )}
            </div>
        </ShopLayout>
    );
}
