import { Head, Link, useForm } from '@inertiajs/react';
import ShopLayout from '../../Layouts/ShopLayout';

export default function Login() {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function submit(event) {
        event.preventDefault();
        post('/login');
    }

    return (
        <ShopLayout>
            <Head title="ورود — helixShop" />
            <div className="wrap">
                <div className="mx-auto mt-10 max-w-md">
                    <div className="card p-6">
                        <h1 className="text-2xl font-extrabold">ورود</h1>
                        <p className="mt-2 text-sm text-muted">وارد حساب خود شوید.</p>
                        <form onSubmit={submit} className="mt-6 flex flex-col gap-4" noValidate>
                            {errors.email ? (
                                <p role="alert" className="rounded-xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm font-semibold text-danger">
                                    {errors.email}
                                </p>
                            ) : null}
                            <div>
                                <label htmlFor="login-email" className="field-label">
                                    ایمیل (اجباری)
                                </label>
                                <input
                                    id="login-email"
                                    type="email"
                                    autoComplete="email"
                                    spellCheck={false}
                                    value={data.email}
                                    onChange={(event) => setData('email', event.target.value)}
                                    aria-invalid={!!errors.email}
                                    className="input"
                                />
                            </div>
                            <div>
                                <label htmlFor="login-password" className="field-label">
                                    رمز عبور (اجباری)
                                </label>
                                <input
                                    id="login-password"
                                    type="password"
                                    autoComplete="current-password"
                                    value={data.password}
                                    onChange={(event) => setData('password', event.target.value)}
                                    aria-invalid={!!errors.password}
                                    className="input"
                                />
                                {errors.password ? (
                                    <p className="field-error" role="alert">
                                        {errors.password}
                                    </p>
                                ) : null}
                            </div>
                            <label className="flex min-h-11 cursor-pointer items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={data.remember}
                                    onChange={(event) => setData('remember', event.target.checked)}
                                    className="h-5 w-5 accent-[#7c3aed]"
                                />
                                مرا به خاطر بسپار
                            </label>
                            <button type="submit" disabled={processing} aria-busy={processing} className="btn btn-primary w-full">
                                {processing ? 'در حال ورود…' : 'ورود'}
                            </button>
                        </form>
                        <p className="mt-5 text-center text-sm text-muted">
                            حساب ندارید؟{' '}
                            <Link href="/register" className="font-bold text-teal hover:text-teal-light">
                                ثبت‌نام
                            </Link>
                        </p>
                    </div>
                </div>
            </div>
        </ShopLayout>
    );
}
