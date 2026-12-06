import { Head, Link } from '@inertiajs/react';
import CategoryTile from '../../Components/CategoryTile';
import EmptyState from '../../Components/EmptyState';
import ShopLayout from '../../Layouts/ShopLayout';

export default function CategoriesIndex({ categories }) {
    return (
        <ShopLayout>
            <Head title="دسته‌بندی‌ها — helixShop" />
            <div className="wrap">
                <nav aria-label="بردکرامب" className="mt-6 text-sm text-muted">
                    <ol className="flex flex-wrap items-center gap-2">
                        <li>
                            <Link href="/" className="hover:text-teal">
                                خانه
                            </Link>
                        </li>
                        <li aria-hidden="true">‹</li>
                        <li aria-current="page" className="font-semibold text-ink">
                            دسته‌بندی‌ها
                        </li>
                    </ol>
                </nav>

                <h1 className="mt-4 text-2xl font-extrabold sm:text-[28px]">دسته‌بندی‌ها</h1>

                {categories.length > 0 ? (
                    <div className="mt-6 grid grid-cols-3 gap-3 md:grid-cols-4 lg:grid-cols-6 lg:gap-4">
                        {categories.map((category) => (
                            <CategoryTile key={category.id} category={category} />
                        ))}
                    </div>
                ) : (
                    <div className="mt-6">
                        <EmptyState title="هنوز دسته‌ای اینجا نیست" actionHref="/courses" actionLabel="مشاهده همه دوره‌ها" />
                    </div>
                )}
            </div>
        </ShopLayout>
    );
}
