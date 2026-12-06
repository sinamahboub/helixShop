import { Head, Link, useForm } from '@inertiajs/react';
import ShopLayout from '../../Layouts/ShopLayout';

function Field({ id, label, required, error, hint, children }) {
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
            {hint && !error ? <p className="field-hint">{hint}</p> : null}
        </div>
    );
}

export default function Register() {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        mobile: '',
    });

    function submit(event) {
        event.preventDefault();
        post('/register');
    }

    return (
        <ShopLayout>
            <Head title="ثبت‌نام — helixShop" />
            <div className="wrap">
                <div className="mx-auto mt-10 max-w-md">
                    <div className="card p-6">
                        <h1 className="text-2xl font-extrabold">ثبت‌نام</h1>
                        <p className="mt-2 text-sm text-muted">حساب تازه بسازید تا بتوانید دوره بخرید.</p>
                        <form onSubmit={submit} className="mt-6 flex flex-col gap-4" noValidate>
                            <Field id="register-name" label="نام و نام خانوادگی" required error={errors.name}>
                                <input
                                    id="register-name"
                                    type="text"
                                    autoComplete="name"
                                    value={data.name}
                                    onChange={(event) => setData('name', event.target.value)}
                                    aria-invalid={!!errors.name}
                                    className="input"
                                />
                            </Field>
                            <Field id="register-email" label="ایمیل" required error={errors.email}>
                                <input
                                    id="register-email"
                                    type="email"
                                    autoComplete="email"
                                    spellCheck={false}
                                    value={data.email}
                                    onChange={(event) => setData('email', event.target.value)}
                                    aria-invalid={!!errors.email}
                                    className="input"
                                />
                            </Field>
                            <Field id="register-password" label="رمز عبور" required error={errors.password} hint="حداقل ۸ نویسه">
                                <input
                                    id="register-password"
                                    type="password"
                                    autoComplete="new-password"
                                    value={data.password}
                                    onChange={(event) => setData('password', event.target.value)}
                                    aria-invalid={!!errors.password}
                                    className="input"
                                />
                            </Field>
                            <Field id="register-password-confirmation" label="تکرار رمز عبور" required error={errors.password_confirmation}>
                                <input
                                    id="register-password-confirmation"
                                    type="password"
                                    autoComplete="new-password"
                                    value={data.password_confirmation}
                                    onChange={(event) => setData('password_confirmation', event.target.value)}
                                    aria-invalid={!!errors.password_confirmation}
                                    className="input"
                                />
                            </Field>
                            <Field id="register-mobile" label="موبایل" error={errors.mobile}>
                                <input
                                    id="register-mobile"
                                    type="tel"
                                    autoComplete="tel"
                                    value={data.mobile}
                                    onChange={(event) => setData('mobile', event.target.value)}
                                    aria-invalid={!!errors.mobile}
                                    className="input"
                                />
                            </Field>
                            <button type="submit" disabled={processing} aria-busy={processing} className="btn btn-primary mt-2 w-full">
                                {processing ? 'در حال ثبت‌نام…' : 'ثبت‌نام'}
                            </button>
                        </form>
                        <p className="mt-5 text-center text-sm text-muted">
                            حساب دارید؟{' '}
                            <Link href="/login" className="font-bold text-teal hover:text-teal-light">
                                ورود
                            </Link>
                        </p>
                    </div>
                </div>
            </div>
        </ShopLayout>
    );
}
