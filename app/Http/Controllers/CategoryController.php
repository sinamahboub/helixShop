<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\CategoryService;
use App\Services\ShopPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public browsing of categories (spec v3 §7). Read-only: no cart,
 * checkout or order logic lives here.
 */
class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $categories,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Categories/Index', [
            'categories' => $this->categories->displayList(),
        ]);
    }

    public function show(Request $request, Category $category): Response
    {
        // A category with no real products has no page (spec v3 §5.3 guard).
        if ($this->categories->realProductCount($category) === 0) {
            abort(404);
        }

        $sort = $request->query('sort', 'default');
        $sort = in_array($sort, ['default', 'newest', 'cheapest', 'expensive'], true) ? $sort : 'default';

        $minPrice = $request->query('min_price');
        $minPrice = is_numeric($minPrice) && (int) $minPrice >= 0 ? (int) $minPrice : null;

        $maxPrice = $request->query('max_price');
        $maxPrice = is_numeric($maxPrice) && (int) $maxPrice >= 0 ? (int) $maxPrice : null;

        $search = $request->query('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';

        $view = $request->query('view', 'list');
        $view = in_array($view, ['list', 'grid'], true) ? $view : 'list';

        $categoryIds = [$category->id];

        foreach ($category->children as $child) {
            $categoryIds[] = $child->id;
        }

        // Products of this category and its direct children: the parent
        // category page shows the child's course too, because the parent
        // itself has no direct products (spec v3 §1, §7.2).
        $products = Product::query()
            ->active()
            ->whereIn('category_id', $categoryIds)
            ->when($search !== '', fn ($query) => $query->where('title', 'like', '%'.$search.'%'))
            ->when($minPrice !== null, fn ($query) => $query->where('price', '>=', $minPrice))
            ->when($maxPrice !== null, fn ($query) => $query->where('price', '<=', $maxPrice))
            ->when($sort === 'newest', fn ($query) => $query->latest())
            ->when($sort === 'cheapest', fn ($query) => $query->orderBy('price'))
            ->when($sort === 'expensive', fn ($query) => $query->orderByDesc('price'))
            ->when($sort === 'default', fn ($query) => $query->latest())
            ->with('category')
            ->get();

        $siblings = $this->categories->displayList()
            ->filter(fn (array $row): bool => $row['id'] !== $category->id)
            ->values()
            ->all();

        return Inertia::render('Categories/Show', [
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'parent' => $category->parent !== null ? [
                    'id' => $category->parent->id,
                    'name' => $category->parent->name,
                    'slug' => $category->parent->slug,
                ] : null,
                'product_count' => $this->categories->realProductCount($category),
            ],
            'products' => $products->map(fn (Product $product) => ShopPresenter::productCard($product))->all(),
            'siblings' => $siblings,
            'filters' => [
                'sort' => $sort,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'q' => $search,
                'view' => $view,
            ],
        ]);
    }
}
