<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EnrollmentStatus;
use App\Models\Product;
use App\Services\AccessService;
use App\Services\ShopPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public course detail page (spec v3 §8). Read-only: buying happens
 * through the cart, never from here.
 */
class CourseController extends Controller
{
    public function __construct(
        private readonly AccessService $access,
    ) {}

    /**
     * All courses, with optional title search (the header search box
     * submits here) and sorting. Read-only.
     */
    public function index(Request $request): Response
    {
        $sort = $request->query('sort', 'default');
        $sort = in_array($sort, ['default', 'newest', 'cheapest', 'expensive'], true) ? $sort : 'default';

        $search = $request->query('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';

        $products = Product::query()
            ->active()
            ->when($search !== '', fn ($query) => $query->where('title', 'like', '%'.$search.'%'))
            ->when($sort === 'newest', fn ($query) => $query->latest())
            ->when($sort === 'cheapest', fn ($query) => $query->orderBy('price'))
            ->when($sort === 'expensive', fn ($query) => $query->orderByDesc('price'))
            ->when($sort === 'default', fn ($query) => $query->latest())
            ->with('category')
            ->get();

        return Inertia::render('Courses/Index', [
            'products' => $products->map(fn (Product $product) => ShopPresenter::productCard($product))->all(),
            'filters' => [
                'sort' => $sort,
                'q' => $search,
            ],
        ]);
    }

    public function show(Product $product): Response
    {
        if (! $product->is_active) {
            abort(404);
        }

        $product->load([
            'category',
            'chapters' => fn ($query) => $query->active()->ordered()
                ->with(['lessons' => fn ($lessonQuery) => $lessonQuery->active()->ordered()]),
        ]);

        $user = Auth::user();
        $hasAccess = $user !== null && $this->access->hasAccess($user, $product);

        $sold = $product->enrollments()->where('status', EnrollmentStatus::Active)->count();
        $canBuy = $product->capacity === null || $sold < $product->capacity;

        $similar = Product::query()
            ->active()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->latest()
            ->limit(4)
            ->with('category')
            ->get();

        $chapters = $product->chapters->map(fn ($chapter) => [
            'id' => $chapter->id,
            'title' => $chapter->title,
            'lessons' => $chapter->lessons->map(fn ($lesson) => [
                'id' => $lesson->id,
                'title' => $lesson->title,
                'is_preview' => $lesson->is_preview,
            ])->all(),
        ])->all();

        return Inertia::render('Courses/Show', [
            'product' => [
                ...ShopPresenter::productCard($product),
                // Shown only when the value really exists: access duration
                // NULL means "no row", not "lifetime" (spec v3 §8.1).
                'access_duration_days' => $product->access_duration_days,
                'has_file' => $product->file_ref !== null && $product->file_ref !== '',
                'chapters' => $chapters,
                'chapter_count' => count($chapters),
                'lesson_count' => collect($chapters)->sum(fn (array $chapter) => count($chapter['lessons'])),
            ],
            'similar' => $similar->map(fn (Product $item) => ShopPresenter::productCard($item))->all(),
            'has_access' => $hasAccess,
            'can_buy' => $canBuy,
        ]);
    }
}
