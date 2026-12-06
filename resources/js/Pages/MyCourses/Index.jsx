import { Head, Link, usePage } from '@inertiajs/react';
import CourseCard from '../../Components/CourseCard';
import EmptyState from '../../Components/EmptyState';
import ShopLayout from '../../Layouts/ShopLayout';
import { faNumber } from '../../lib/format';

export default function MyCoursesIndex({ enrollments }) {
    const { csrf } = usePage().props;

    return (
        <ShopLayout>
            <Head title="دوره‌های من — helixShop" />
            <div className="wrap">
                <h1 className="mt-6 text-2xl font-extrabold sm:text-[28px]">دوره‌های من</h1>
                <p className="mt-2 text-sm text-muted">{faNumber(enrollments.length)} دوره خریداری‌شده</p>

                {enrollments.length === 0 ? (
                    <div className="mt-6">
                        <EmptyState title="هنوز دوره‌ای نخریده‌اید" actionHref="/courses" actionLabel="مشاهده دوره‌ها" />
                    </div>
                ) : (
                    <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        {enrollments.map((enrollment) => (
                            <div key={enrollment.id} className="flex flex-col">
                                <div className="flex-1">
                                    <CourseCard product={enrollment.product} />
                                </div>
                                <div className="card mt-2 border-t-0 p-4">
                                    {enrollment.can_download && enrollment.has_file ? (
                                        <form method="POST" action={`/downloads/enrollments/${enrollment.id}`}>
                                            <input type="hidden" name="_token" value={csrf} />
                                            <button type="submit" className="btn btn-primary min-h-11 w-full text-[13px]">
                                                دانلود فایل دوره
                                            </button>
                                            <p className="mt-2 text-center text-xs text-muted">
                                                {faNumber(enrollment.remaining_downloads)} دانلود باقی مانده است
                                            </p>
                                        </form>
                                    ) : (
                                        <p className="text-center text-xs leading-5 text-muted">
                                            {enrollment.has_file
                                                ? `دانلودها تمام شده است (${faNumber(5 - enrollment.remaining_downloads)} از ۵)`
                                                : 'فایل این دوره هنوز مشخص نشده است'}
                                        </p>
                                    )}
                                    <Link
                                        href={`/courses/${enrollment.product.slug}`}
                                        className="mt-3 block text-center text-sm font-bold text-teal hover:text-teal-light"
                                    >
                                        مشاهده دوره
                                    </Link>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </ShopLayout>
    );
}
