import { Link, useForm } from '@inertiajs/react';
import { faPrice } from '../lib/format';
import CourseCover from './CourseCover';

/**
 * Course card, identical on every page (spec v3 §6).
 * Only real data is rendered: no rating, teacher, discount or student
 * count exists, so none is shown.
 */
export default function CourseCard({ product, showCategory = true }) {
    const { post, processing } = useForm({ product_id: product.id, quantity: 1 });

    function addToCart(event) {
        event.preventDefault();
        post('/cart');
    }

    return (
        <article className="card course-card flex h-full flex-col p-2">
            <Link href={`/courses/${product.slug}`} aria-label={`مشاهده دوره ${product.title}`}>
                <CourseCover product={product} />
            </Link>
            <div className="flex flex-1 flex-col gap-2 p-2 sm:p-3">
                {showCategory && product.category && (
                    <Link
                        href={`/categories/${product.category.slug}`}
                        className="inline-block py-1 text-xs font-semibold text-teal hover:text-teal-light"
                    >
                        {product.category.name}
                    </Link>
                )}
                <h3 className="line-clamp-2 text-sm font-bold leading-6">
                    <Link href={`/courses/${product.slug}`}>{product.title}</Link>
                </h3>
                {product.description ? (
                    <p className="line-clamp-2 text-xs leading-5 text-muted">{product.description}</p>
                ) : null}
                {product.is_new ? (
                    <div className="flex flex-wrap gap-2">
                        <span className="chip chip-new">جدید</span>
                    </div>
                ) : null}
                <p className="mt-auto pt-1 text-base font-bold">
                    {faPrice(product.price)}
                </p>
                <div className="flex gap-2">
                    <Link href={`/courses/${product.slug}`} className="btn btn-ghost min-h-11 flex-1 px-3 text-[13px]">
                        مشاهده دوره
                    </Link>
                    <button
                        type="button"
                        onClick={addToCart}
                        disabled={processing}
                        aria-busy={processing}
                        className="btn btn-primary min-h-11 flex-1 px-3 text-[13px]"
                    >
                        {processing ? 'در حال افزودن…' : 'افزودن به سبد'}
                    </button>
                </div>
            </div>
        </article>
    );
}
