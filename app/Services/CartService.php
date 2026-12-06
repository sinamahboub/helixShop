<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

class CartService
{
    private const SESSION_KEY = 'cart';
    private const SESSION_COUPON_KEY = 'cart_coupon_code';

    /**
     * The cart stores only product ids and quantities in the session.
     * Prices are always read from the database, never trusted from the client.
     *
     * @return array<int, int> product_id => quantity
     */
    public function rawItems(): array
    {
        return (array) session(self::SESSION_KEY, []);
    }

    /**
     * @return Collection<int, array{product: Product, quantity: int, unit_price: int, total: int}>
     */
    public function items(): Collection
    {
        $raw = $this->rawItems();

        if ($raw === []) {
            return collect();
        }

        $products = Product::query()
            ->whereIn('id', array_keys($raw))
            ->get()
            ->keyBy('id');

        return collect($raw)
            ->map(fn (int $quantity, int $productId) => [
                'product' => $products->get($productId),
                'quantity' => $quantity,
            ])
            ->filter(fn (array $row) => $row['product'] !== null)
            ->map(fn (array $row) => array_merge($row, [
                'unit_price' => $row['product']->price,
                'total' => $row['product']->price * $row['quantity'],
            ]))
            ->values();
    }

    public function add(Product $product, int $quantity = 1): void
    {
        if (! $product->is_active) {
            throw new \InvalidArgumentException('Product is not active.');
        }

        if ($quantity < 1) {
            throw new \InvalidArgumentException('Quantity must be at least 1.');
        }

        $items = $this->rawItems();
        $items[$product->id] = ($items[$product->id] ?? 0) + $quantity;
        session([self::SESSION_KEY => $items]);
    }

    public function updateQuantity(Product $product, int $quantity): void
    {
        $items = $this->rawItems();

        if ($quantity < 1) {
            unset($items[$product->id]);
        } else {
            $items[$product->id] = $quantity;
        }

        session([self::SESSION_KEY => $items]);
    }

    public function remove(Product $product): void
    {
        $items = $this->rawItems();
        unset($items[$product->id]);
        session([self::SESSION_KEY => $items]);
    }

    public function clear(): void
    {
        session()->forget([self::SESSION_KEY, self::SESSION_COUPON_KEY]);
    }

    public function count(): int
    {
        return array_sum($this->rawItems());
    }

    public function isEmpty(): bool
    {
        return $this->rawItems() === [];
    }

    /** Subtotal in Toman, from database prices. */
    public function subtotal(): int
    {
        return $this->items()->sum('total');
    }

    public function setCouponCode(string $code): void
    {
        session([self::SESSION_COUPON_KEY => $code]);
    }

    public function couponCode(): ?string
    {
        $code = session(self::SESSION_COUPON_KEY);

        return is_string($code) && $code !== '' ? $code : null;
    }

    public function clearCouponCode(): void
    {
        session()->forget(self::SESSION_COUPON_KEY);
    }
}
