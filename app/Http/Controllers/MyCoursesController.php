<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The customer's own courses (spec v3 §5.1: shown only when the user
 * has enrollments). Read-only; downloads go through DownloadController.
 */
class MyCoursesController extends Controller
{
    public function index(): Response
    {
        $enrollments = Enrollment::query()
            ->where('user_id', Auth::id())
            ->active()
            ->with('product.category')
            ->get();

        return Inertia::render('MyCourses/Index', [
            'enrollments' => $enrollments->map(fn (Enrollment $enrollment) => [
                'id' => $enrollment->id,
                'product' => [
                    'id' => $enrollment->product->id,
                    'title' => $enrollment->product->title,
                    'slug' => $enrollment->product->slug,
                    'description' => $enrollment->product->description,
                    'price' => $enrollment->product->price,
                    'image' => $enrollment->product->image,
                    'category' => $enrollment->product->category !== null ? [
                        'id' => $enrollment->product->category->id,
                        'name' => $enrollment->product->category->name,
                        'slug' => $enrollment->product->category->slug,
                    ] : null,
                ],
                'remaining_downloads' => $enrollment->remainingDownloads(),
                'can_download' => $enrollment->canDownload(),
                'has_file' => $enrollment->product->file_ref !== null && $enrollment->product->file_ref !== '',
            ])->all(),
        ]);
    }
}
