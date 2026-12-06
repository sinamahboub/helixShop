<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;

/**
 * Shapes products for the React pages. Only real fields are exposed:
 * no rating, teacher, discount or student count exists in the data,
 * so none is ever sent to the frontend.
 */
class ShopPresenter
{
    /** @return array<string, mixed> */
    public static function productCard(Product $product): array
    {
        return [
            'id' => $product->id,
            'title' => $product->title,
            'slug' => $product->slug,
            'description' => $product->description,
            'price' => $product->price,
            'image' => $product->image,
            'is_new' => $product->isNew(),
            'created_at' => $product->created_at?->toISOString(),
            'category' => $product->category !== null ? [
                'id' => $product->category->id,
                'name' => $product->category->name,
                'slug' => $product->category->slug,
            ] : null,
        ];
    }
}
