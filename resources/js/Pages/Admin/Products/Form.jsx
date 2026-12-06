import { Link, useForm } from '@inertiajs/react';
import AdminLayout, { FieldError } from '../AdminLayout';

export default function ProductForm({ product, categories }) {
    const editing = product !== null;
    const { data, setData, post, put, processing, errors } = useForm({
        title: product?.title ?? '',
        slug: product?.slug ?? '',
        description: product?.description ?? '',
        price: product?.price ?? '',
        image: product?.image ?? '',
        category_id: product?.category_id ?? null,
        stock: product?.stock ?? 0,
        is_active: product?.is_active ?? true,
        product_type: product?.product_type ?? 'course',
        access_duration_days: product?.access_duration_days ?? '',
        capacity: product?.capacity ?? '',
        file_ref: product?.file_ref ?? '',
    });

    function submit(event) {
        event.preventDefault();
        if (editing) {
            put(`/admin/products/${product.id}`);
        } else {
            post('/admin/products');
        }
    }

    return (
        <AdminLayout title={editing ? `ویرایش ${product.title}` : 'محصول جدید'}>
            <form onSubmit={submit} className="card mt-6 flex max-w-2xl flex-col gap-5 p-5">
                <div>
                    <label htmlFor="product-title" className="field-label">
                        عنوان *
                    </label>
                    <input
                        id="product-title"
                        type="text"
                        value={data.title}
                        onChange={(event) => setData('title', event.target.value)}
                        aria-invalid={Boolean(errors.title)}
                        className="input"
                    />
                    <FieldError message={errors.title} />
                </div>

                <div>
                    <label htmlFor="product-slug" className="field-label">
                        اسلاگ (انگلیسی، بدون فاصله) *
                    </label>
                    <input
                        id="product-slug"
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
                    <label htmlFor="product-description" className="field-label">
                        توضیحات
                    </label>
                    <textarea
                        id="product-description"
                        rows="4"
                        value={data.description}
                        onChange={(event) => setData('description', event.target.value)}
                        aria-invalid={Boolean(errors.description)}
                        className="input py-3"
                    />
                    <FieldError message={errors.description} />
                </div>

                <div className="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label htmlFor="product-price" className="field-label">
                            قیمت (تومان) *
                        </label>
                        <input
                            id="product-price"
                            type="number"
                            min="1"
                            step="1"
                            value={data.price}
                            onChange={(event) => setData('price', event.target.value === '' ? '' : Number(event.target.value))}
                            aria-invalid={Boolean(errors.price)}
                            className="input"
                        />
                        <FieldError message={errors.price} />
                    </div>
                    <div>
                        <label htmlFor="product-stock" className="field-label">
                            موجودی *
                        </label>
                        <input
                            id="product-stock"
                            type="number"
                            min="0"
                            step="1"
                            value={data.stock}
                            onChange={(event) => setData('stock', event.target.value === '' ? '' : Number(event.target.value))}
                            aria-invalid={Boolean(errors.stock)}
                            className="input"
                        />
                        <FieldError message={errors.stock} />
                    </div>
                </div>

                <div className="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label htmlFor="product-category" className="field-label">
                            دسته‌بندی
                        </label>
                        <select
                            id="product-category"
                            value={data.category_id ?? ''}
                            onChange={(event) =>
                                setData('category_id', event.target.value === '' ? null : Number(event.target.value))
                            }
                            aria-invalid={Boolean(errors.category_id)}
                            className="input"
                        >
                            <option value="">بدون دسته</option>
                            {categories.map((category) => (
                                <option key={category.id} value={category.id}>
                                    {category.name}
                                </option>
                            ))}
                        </select>
                        <FieldError message={errors.category_id} />
                    </div>
                    <div>
                        <label htmlFor="product-type" className="field-label">
                            نوع محصول *
                        </label>
                        <select
                            id="product-type"
                            value={data.product_type}
                            onChange={(event) => setData('product_type', event.target.value)}
                            aria-invalid={Boolean(errors.product_type)}
                            className="input"
                        >
                            <option value="course">دوره آموزشی</option>
                            <option value="download">فایل دانلودی</option>
                        </select>
                        <FieldError message={errors.product_type} />
                    </div>
                </div>

                <div className="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label htmlFor="product-duration" className="field-label">
                            مدت دسترسی (روز)
                        </label>
                        <input
                            id="product-duration"
                            type="number"
                            min="0"
                            step="1"
                            value={data.access_duration_days}
                            onChange={(event) =>
                                setData('access_duration_days', event.target.value === '' ? '' : Number(event.target.value))
                            }
                            aria-invalid={Boolean(errors.access_duration_days)}
                            className="input"
                        />
                        <FieldError message={errors.access_duration_days} />
                    </div>
                    <div>
                        <label htmlFor="product-capacity" className="field-label">
                            ظرفیت
                        </label>
                        <input
                            id="product-capacity"
                            type="number"
                            min="0"
                            step="1"
                            value={data.capacity}
                            onChange={(event) => setData('capacity', event.target.value === '' ? '' : Number(event.target.value))}
                            aria-invalid={Boolean(errors.capacity)}
                            className="input"
                        />
                        <FieldError message={errors.capacity} />
                    </div>
                </div>

                <div>
                    <label htmlFor="product-image" className="field-label">
                        تصویر (مسیر فایل)
                    </label>
                    <input
                        id="product-image"
                        type="text"
                        dir="ltr"
                        value={data.image}
                        onChange={(event) => setData('image', event.target.value)}
                        aria-invalid={Boolean(errors.image)}
                        className="input"
                    />
                    <FieldError message={errors.image} />
                </div>

                <div>
                    <label htmlFor="product-file-ref" className="field-label">
                        مرجع فایل دوره (file_ref)
                    </label>
                    <input
                        id="product-file-ref"
                        type="text"
                        dir="ltr"
                        value={data.file_ref}
                        onChange={(event) => setData('file_ref', event.target.value)}
                        aria-invalid={Boolean(errors.file_ref)}
                        className="input"
                    />
                    <FieldError message={errors.file_ref} />
                </div>

                <label className="flex items-center gap-2 text-sm font-semibold">
                    <input
                        type="checkbox"
                        checked={data.is_active}
                        onChange={(event) => setData('is_active', event.target.checked)}
                        className="h-5 w-5 accent-violet-600"
                    />
                    محصول فعال است
                </label>
                <FieldError message={errors.is_active} />

                <div className="flex gap-3">
                    <button type="submit" disabled={processing} className="btn btn-primary min-h-11 px-5">
                        {processing ? 'در حال ذخیره…' : editing ? 'ذخیره تغییرات' : 'ساخت محصول'}
                    </button>
                    <Link href="/admin/products" className="btn btn-ghost min-h-11 px-5">
                        انصراف
                    </Link>
                </div>
            </form>
        </AdminLayout>
    );
}
