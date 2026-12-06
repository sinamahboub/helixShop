<?php

namespace App\Http\Middleware;

use App\Models\Enrollment;
use App\Services\CartService;
use App\Services\CategoryService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user !== null ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                ] : null,
            ],
            'cartCount' => app(CartService::class)->count(),
            'myCoursesCount' => $user !== null
                ? Enrollment::query()->where('user_id', $user->id)->active()->count()
                : 0,
            // Header, second nav row and footer all show the same real
            // categories (spec v3 §5.3 guard: only categories whose real
            // product count is above zero).
            'navCategories' => app(CategoryService::class)->displayList(),
            // Plain (non-Inertia) forms — the one-time download POST —
            // need the token.
            'csrf' => csrf_token(),
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'status' => $request->session()->get('status'),
            ],
        ];
    }
}
