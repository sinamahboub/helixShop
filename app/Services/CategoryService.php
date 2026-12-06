<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Collection;

/**
 * Display rules for categories (spec v3 §1 and §5.3).
 *
 * A category is shown only when its real product count is greater than
 * zero. The real count is its own active products plus the active
 * products of its direct children. Categories have no is_active column,
 * so visibility comes from products, never from a flag.
 */
class CategoryService
{
    /**
     * Categories with a real product count above zero, each as
     * ['id', 'name', 'slug', 'product_count'].
     *
     * @return Collection<int, array{id: int, name: string, slug: string, product_count: int}>
     */
    public function displayList(): Collection
    {
        $categories = Category::query()
            ->withCount(['products as active_products_count' => fn ($query) => $query->active()])
            ->orderBy('id')
            ->get();

        $byId = $categories->keyBy('id');

        return $categories
            ->map(function (Category $category) use ($byId): array {
                $count = $category->active_products_count;

                foreach ($byId->where('parent_id', $category->id) as $child) {
                    $count += $child->active_products_count;
                }

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'product_count' => $count,
                ];
            })
            ->filter(fn (array $row): bool => $row['product_count'] > 0)
            ->values();
    }

    /** Real product count (direct + direct children) for one category. */
    public function realProductCount(Category $category): int
    {
        $count = $category->products()->active()->count();

        foreach ($category->children as $child) {
            $count += $child->products()->active()->count();
        }

        return $count;
    }
}
