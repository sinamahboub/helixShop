<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\DownloadScope;
use App\Models\DownloadToken;
use App\Models\Enrollment;
use App\Services\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadController extends Controller
{
    public function __construct(
        private readonly AccessService $access,
    ) {}

    /**
     * Create a one-time download token for one of the customer's own
     * enrollments and redirect to the temporary signed file URL.
     * The raw token is never stored — only its sha256 hash.
     */
    public function create(Enrollment $enrollment): RedirectResponse
    {
        $user = auth()->user();

        if ($enrollment->user_id !== $user->id) {
            abort(403);
        }

        if (! $enrollment->canDownload()) {
            return back()->withErrors(['download' => 'سقف دانلود این دوره تمام شده یا دسترسی آن فعال نیست.']);
        }

        $product = $enrollment->product;

        if ($product->file_ref === null || $product->file_ref === '') {
            return back()->withErrors(['download' => 'فایل این دوره هنوز مشخص نشده است.']);
        }

        ['token' => $rawToken] = $this->access->createDownloadToken(
            $enrollment,
            DownloadScope::CourseFile,
            null,
            60,
        );

        return redirect()->to(URL::temporarySignedRoute(
            'downloads.file',
            now()->addMinutes(60),
            ['token' => $rawToken],
        ));
    }

    /**
     * Serve the course file behind a one-time token.
     *
     * The token is looked up by hash, must still be usable (not expired,
     * not revoked, not already consumed, enrollment still active with
     * downloads left), and the file must exist on the private disk.
     * A missing file never consumes anything: a failed download does
     * not count.
     */
    public function file(Request $request, string $token): StreamedResponse
    {
        $downloadToken = DownloadToken::query()
            ->where('token_hash', hash('sha256', $token))
            ->first();

        if ($downloadToken === null) {
            abort(404);
        }

        $enrollment = $downloadToken->enrollment;
        $product = $enrollment->product;

        if (! $downloadToken->canUse()) {
            abort(410, 'این لینک دانلود منقضی یا مصرف شده است.');
        }

        if ($product->file_ref === null || $product->file_ref === '') {
            abort(404);
        }

        $path = $this->safeRelativePath($product->file_ref);

        if ($path === null || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        // Consumed atomically (row locks): a second request with the same
        // token finds download_count already at max and is refused.
        if (! $this->access->consumeDownload($downloadToken)) {
            abort(410, 'این لینک دانلود منقضی یا مصرف شده است.');
        }

        return Storage::disk('local')->download($path, basename($path));
    }

    /**
     * file_ref must stay a plain relative path inside the private disk.
     * Absolute paths and `..` segments (path traversal) are rejected.
     */
    private function safeRelativePath(string $fileRef): ?string
    {
        $normalized = str_replace('\\', '/', $fileRef);

        if (str_starts_with($normalized, '/') || str_contains($normalized, "\0")) {
            return null;
        }

        foreach (explode('/', $normalized) as $segment) {
            if ($segment === '..') {
                return null;
            }
        }

        $clean = ltrim($normalized, '/');

        return $clean === '' ? null : $clean;
    }
}
