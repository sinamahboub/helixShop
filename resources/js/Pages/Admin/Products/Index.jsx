import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AdminLayout, { Pagination } from '../AdminLayout';
import EmptyState from '../../../Components/EmptyState';
import { faDate, faNumber, faPrice } from '../../../lib/format';

export default function ProductsIndex({ products, categories, filters }) {
    const [search, setSearch] = useState(filters.q ?? '');
    const [categoryId, setCategoryId] = useState(filters.category_id ? String(filters.category_id) : '');
    const [isActive, setIsActive] = useState(filters.is_active ?? '');
    const { delete: destroy, processing } = useForm();

    function confirmDelete(product) {
        if (window.confirm(`محصول «${product.title}» حذف شود؟`)) {
            destroy(`/admin/products/${product.id}`);
        }
    }

    return (
        <AdminLayout title="محصولات">
            <div className="mt-6 flex flex-wrap items-center justify-between gap-3">
                <form action="/admin/products" method="get" className="flex flex-wrap items-end gap-3">
                    <div>
                        <label htmlFor="products-q" className="field-label">
                            جستجو
                        </label>
                        <input
                            id="products-q"
                            name="q"
                            type="search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="عنوان محصول…"
                            className="input w-56"
                        />
                    </div>
                    <div>
                        <label htmlFor="products-category" className="field-label">
                            دسته‌بندی
                        </label>
                        <select
                            id="products-category"
                            name="category_id"
                            value={categoryId}
                            onChange={(event) => setCategoryId(event.target.value)}
                            className="input w-44"
                        >
                            <option value="">همه دسته‌ها</option>
                            {categories.map((category) => (
                                <option key={category.id} value={category.id}>
                                    {category.name}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div>
                        <label htmlFor="products-active" className="field-label">
                            وضعیت
                        </label>
                        <select
                            id="products-active"
                            name="is_active"
                            value={isActive}
                            onChange={(event) => setIsActive(event.target.value)}
                            className="input w-32"
                        >
                            <option value="">همه</option>
                            <option value="1">فعال</option>
                            <option value="0">غیرفعال</option>
                        </select>
                    </div>
                    <button type="submit" className="btn btn-primary min-h-11 px-4">
                        فیلتر
                    </button>
                </form>
                <Link href="/admin/products/create" className="btn btn-primary min-h-11 px-4">
                    محصول جدید
                </Link>
            </div>

            {products.data.length === 0 ? (
                <div className="mt-6">
                    <EmptyState title="محصولی پیدا نشد" actionHref="/admin/products/create" actionLabel="ساخت محصول جدید" />
                </div>
            ) : (
                <>
                    <div className="mt-6 overflow-x-auto">
                        <table className="w-full min-w-[720px] border-collapse text-sm">
                            <thead>
                                <tr className="border-b border-line text-start text-muted">
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        عنوان
                                    </th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        دسته
                                    </th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        قیمت
                                    </th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        موجودی
                                    </th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        نوع
                                    </th>
                                    <th scope="col" className="px-3 py-3 text-start font-semibold">
                                        وضعیت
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
                                {products.data.map((product) => (
                                    <tr key={product.id} className="border-b border-line/60">
                                        <td className="px-3 py-3 font-bold">
                                            <Link href={`/admin/products/${product.id}/edit`} className="hover:text-teal">
                                                {product.title}
                                            </Link>
                                            <span className="block text-xs font-normal text-muted" dir="ltr">
                                                {product.slug}
                                            </span>
                                        </td>
                                        <td className="px-3 py-3">{product.category_name ?? '—'}</td>
                                        <td className="px-3 py-3">{faPrice(product.price)}</td>
                                        <td className="px-3 py-3">{faNumber(product.stock)}</td>
                                        <td className="px-3 py-3">{product.product_type === 'course' ? 'دوره' : 'دانلودی'}</td>
                                        <td className="px-3 py-3">
                                            <span className={`chip ${product.is_active ? 'chip-new' : ''}`}>
                                                {product.is_active ? 'فعال' : 'غیرفعال'}
                                            </span>
                                        </td>
                                        <td className="px-3 py-3 text-muted">{faDate(product.created_at)}</td>
                                        <td className="px-3 py-3">
                                            <div className="flex gap-2">
                                                <Link
                                                    href={`/admin/products/${product.id}/edit`}
                                                    className="btn btn-ghost min-h-11 px-3 text-[13px]"
                                                >
                                                    ویرایش
                                                </Link>
                                                <button
                                                    type="button"
                                                    onClick={() => confirmDelete(product)}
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
                    <Pagination links={products.links} />
                </>
            )}
        </AdminLayout>
    );
}
