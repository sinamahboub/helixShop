<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Enrollment;
use App\Models\Product;
use App\Services\CategoryService;
use App\Services\ShopPresenter;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Home page (spec v3 §5). Every section renders only when it has real
 * data; a section without data is hidden, never filled with fake data.
 */
class HomeController extends Controller
{
    public function __construct(
        private readonly CategoryService $categories,
    ) {}

    public function index(): Response
    {
        // Featured course: the newest active course (spec v3 §5.2).
        $featured = Product::query()->active()->with('category')->latest()->first();

        // Bestsellers: only products with at least one completed sale.
        $bestsellers = Product::query()
            ->active()
            ->with('category')
            ->withCount(['orderItems as sold_count' => fn ($query) => $query
                ->whereHas('order', fn ($orderQuery) => $orderQuery->where('order_status', OrderStatus::Completed)),
            ])
            ->having('sold_count', '>', 0)
            ->orderByDesc('sold_count')
            ->limit(8)
            ->get();

        $bestsellerIds = $bestsellers->pluck('id')->all();

        // Newest, excluding the bestsellers above (no duplicates, spec §5.1).
        $newest = Product::query()
            ->active()
            ->with('category')
            ->whereNotIn('id', $bestsellerIds)
            ->latest()
            ->limit(8)
            ->get();

        // One carousel row per display category that has products.
        $categoryRows = $this->categories->displayList()
            ->map(function (array $row) {
                // Products of the category and its direct children.
                $childIds = Category::query()->where('parent_id', $row['id'])->pluck('id')->all();
                $categoryIds = array_merge([$row['id']], $childIds);

                $products = Product::query()
                    ->active()
                    ->whereIn('category_id', $categoryIds)
                    ->with('category')
                    ->latest()
                    ->limit(8)
                    ->get();

                return [
                    'category' => $row,
                    'products' => $products->map(fn (Product $product) => ShopPresenter::productCard($product))->all(),
                ];
            })
            ->filter(fn (array $row): bool => $row['products'] !== [])
            ->values()
            ->all();

        // The customer's own courses, only when they have enrollments.
        $user = Auth::user();
        $myCourses = [];

        if ($user !== null) {
            $myCourses = Enrollment::query()
                ->where('user_id', $user->id)
                ->active()
                ->with('product.category')
                ->get()
                ->map(fn (Enrollment $enrollment) => ShopPresenter::productCard($enrollment->product))
                ->all();
        }

        return Inertia::render('Home', [
            'featured' => $featured !== null ? ShopPresenter::productCard($featured) : null,
            'categories' => $this->categories->displayList(),
            'categoryRows' => $categoryRows,
            'bestsellers' => $bestsellers->map(fn (Product $product) => ShopPresenter::productCard($product))->all(),
            'newest' => $newest->map(fn (Product $product) => ShopPresenter::productCard($product))->all(),
            'myCourses' => $myCourses,
        ]);
    }
}
