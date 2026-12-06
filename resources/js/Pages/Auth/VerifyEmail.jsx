import { Head, Link, useForm, usePage } from '@inertiajs/react';
import ShopLayout from '../../Layouts/ShopLayout';

export default function VerifyEmail() {
    const { post, processing } = useForm({});
    const { props } = usePage();
    const sent = props.flash?.status === 'verification-link-sent';

    function resend(event) {
        event.preventDefault();
        post('/email/verification-notification');
    }

    return (
        <ShopLayout>
            <Head title="تایید ایمیل — helixShop" />
            <div className="wrap">
                <div className="mx-auto mt-10 max-w-md">
                    <div className="card p-6">
                        <h1 className="text-2xl font-extrabold">تایید ایمیل</h1>
                        <p className="mt-3 text-sm leading-7 text-muted">
                            پیش از ادامه، ایمیل خود را تایید کنید: روی لینکی که برایتان فرستاده شد کلیک کنید. اگر ایمیل را
                            نگرفته‌اید، لینک تازه بخواهید.
                        </p>
                        {sent ? (
                            <p role="status" className="mt-4 rounded-xl border border-success/40 bg-success-bg px-4 py-3 text-sm font-semibold text-success">
                                لینک تایید تازه به ایمیل شما فرستاده شد.
                            </p>
                        ) : null}
                        <form onSubmit={resend} className="mt-6">
                            <button type="submit" disabled={processing} aria-busy={processing} className="btn btn-primary w-full">
                                {processing ? 'در حال ارسال…' : 'ارسال دوباره لینک تایید'}
                            </button>
                        </form>
                        <p className="mt-5 text-center text-sm text-muted">
                            <Link href="/" className="font-bold text-teal hover:text-teal-light">
                                بازگشت به خانه
                            </Link>
                        </p>
                    </div>
                </div>
            </div>
        </ShopLayout>
    );
}
