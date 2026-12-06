import { Link, useForm } from '@inertiajs/react';
import AdminLayout, { FieldError, Pagination } from '../AdminLayout';
import EmptyState from '../../../Components/EmptyState';
import { faDate, faNumber } from '../../../lib/format';

function CategoryForm({ editing, allCategories }) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: editing?.name ?? '',
        slug: editing?.slug ?? '',
        parent_id: editing?.parent_id ?? null,
    });

    function submit(event) {
        event.preventDefault();
        if (editing) {
            put(`/admin/categories/${editing.id}`);
        } else {
            post('/admin/categories');
        }
    }

    return (
        <form onSubmit={submit} className="card mt-6 flex flex-col gap-5 p-5">
            <h2 className="text-lg font-bold">{editing ? `ویرایش «${editing.name}»` : 'دسته‌بندی جدید'}</h2>
            <div className="grid gap-5 sm:grid-cols-3">
                <div>
                    <label htmlFor="category-name" className="field-label">
                        نام *
                    </label>
                    <input
                        id="category-name"
                        type="text"
                        value={data.name}
                        onChange={(event) => setData('name', event.target.value)}
                        aria-invalid={Boolean(errors.name)}
                        className="input"
                    />
                    <FieldError message={errors.name} />
                </div>
                <div>
                    <label htmlFor="category-slug" className="field-label">
                        اسلاگ (انگلیسی، بدون فاصله) *
                    </label>
                    <input
                        id="category-slug"
                        type="text"
                        dir="ltr"
                        value={data.slug}
                        onChange={(event) => setData('slug', event.target.value)}
                        aria-invalid={Boolean(errors.slug)}
                        className="input"
                    />
                    <FieldError message={errors.slug} />
                </div>
                <div>
                    <label htmlFor="category-parent" className="field-label">
                        دسته والد
                    </label>
                    <select
                        id="category-parent"
                        value={data.parent_id ?? ''}
                        onChange={(event) => setData('parent_id', event.target.value === '' ? null : Number(event.target.value))}
                        aria-invalid={Boolean(errors.parent_id)}
                        className="input"
                    >
                        <option value="">بدون والد</option>
                        {allCategories
                            .filter((category) => category.id !== editing?.id)
                            .map((category) => (
                                <option key={category.id} value={category.id}>
                                    {category.name}
                                </option>
                            ))}
                    </select>
                    <FieldError message={errors.parent_id} />
                </div>
            </div>
            <div className="flex gap-3">
                <button type="submit" disabled={processing} className="btn btn-primary min-h-11 px-5">
                    {processing ? 'در حال ذخیره…' : editing ? 'ذخیره تغییرات' : 'ساخت دسته‌بندی'}
                </button>
                {editing ? (
                    <Link href="/admin/categories" className="btn btn-ghost min-h-11 px-5">
                        انصراف
                    </Link>
                ) : null}
            </div>
        </form>
    );
}

export default function CategoriesIndex({ categories, all_categories, editing }) {
    const { delete: destroy, processing } = useForm();

    function confirmDelete(category) {
        if (window.confirm(`دسته‌بندی «${category.name}» حذف شود؟`)) {
            destroy(`/admin/categories/${category.id}`);
        }
    }

    return (
        <AdminLayout title="دسته‌بندی‌ها">
            <CategoryForm key={editing?.id ?? 'new'} editing={editing} allCategories={all_categories} />

            {categories.data.length === 0 ? (
                <div className="mt-6">
                    <EmptyState title="هنوز دسته‌بندی‌ای ساخته نشده است" />
                </div>
            ) : (
                <>
                    <div className="mt-6 overflow-x-auto">
                        <table className="w-full min-w-[640px] border-collapse text-sm">
                            <thead>
                                <tr className="border-b border-line text-start text-muted">
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        نام
                                    </th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        والد
                                    </th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        محصولات
                                    </th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        ساخته‌شده
                                    </th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        <span className="sr-only">عملیات</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {categories.data.map((category) => (
                                    <tr key={category.id} className="border-b border-line/60">
                                        <td className="px-3 py-3 font-bold">
                                            {category.name}
                                            <span className="block text-xs font-normal text-muted" dir="ltr">
                                                {category.slug}
                                            </span>
                                        </td>
                                        <td className="px-3 py-3">{category.parent_name ?? '—'}</td>
                                        <td className="px-3 py-3">{faNumber(category.products_count)}</td>
                                        <td className="px-3 py-3 text-muted">{faDate(category.created_at)}</td>
                                        <td className="px-3 py-3">
                                            <div className="flex gap-2">
                                                <Link
                                                    href={`/admin/categories/${category.id}/edit`}
                                                    className="btn btn-ghost min-h-11 px-3 text-[13px]"
                                                >
                                                    ویرایش
                                                </Link>
                                                <button
                                                    type="button"
                                                    onClick={() => confirmDelete(category)}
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
                    <Pagination links={categories.links} />
                </>
            )}
        </AdminLayout>
    );
}
