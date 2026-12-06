<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return Inertia::render('Admin/Categories/Index', [
            'categories' => $this->categoryList(),
            'all_categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'editing' => null,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Category::class);

        return Inertia::render('Admin/Categories/Index', [
            'categories' => $this->categoryList(),
            'all_categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'editing' => null,
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', Category::class);

        $category = Category::create($request->validated());

        return redirect()->route('admin.categories.index')
            ->with('success', 'دسته‌بندی «'.$category->name.'» ساخته شد.');
    }

    public function edit(Category $category): Response
    {
        Gate::authorize('update', $category);

        return Inertia::render('Admin/Categories/Index', [
            'categories' => $this->categoryList(),
            'all_categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'editing' => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'parent_id' => $category->parent_id,
            ],
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        $category->update($request->validated());

        return redirect()->route('admin.categories.index')
            ->with('success', 'دسته‌بندی «'.$category->name.'» به‌روز شد.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        if ($category->products()->exists() || $category->children()->exists()) {
            return back()->with('error', 'این دسته‌بندی محصول یا زیردسته دارد و نمی‌توان آن را حذف کرد.');
        }

        $category->delete();

        return redirect()->route('admin.categories.index')
            ->with('success', 'دسته‌بندی حذف شد.');
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function categoryList()
    {
        return Category::query()
            ->with('parent:id,name')
            ->withCount('products')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'parent_id' => $category->parent_id,
                'parent_name' => $category->parent?->name,
                'products_count' => $category->products_count,
                'created_at' => $category->created_at?->toISOString(),
            ]);
    }
}
