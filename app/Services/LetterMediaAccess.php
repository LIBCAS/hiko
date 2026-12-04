<?php

namespace App\Services;

use App\Models\Letter;
use App\Models\TenantMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LetterMediaAccess
{
    private const CONVERSIONS = ['thumb', 'watermark'];

    /** Resolve a tenant-relative path to a registered original or generated conversion, then check access */
    public function fromPath(Request $request, string $path): BinaryFileResponse
    {
        $this->requireTenant();
        // Match registered letter media, never arbitrary files in app/public
        abort_unless(preg_match('~\A([1-9][0-9]*)/([^/]+|conversions/[^/]+)\z~D', $path, $matches), 404);
        $media = TenantMedia::findOrFail($matches[1]);

        foreach (array_merge([''], self::CONVERSIONS) as $conversion) {
            if ($conversion !== '' && !$media->hasGeneratedConversion($conversion)) {
                continue;
            }
            if ($path === $media->getLetterMediaPath($conversion)) {
                return $this->serve($request, $media, $conversion);
            }
        }

        abort(404);
    }

    /** Check tenant ownership, publication and user permissions before serving a file confined to its media directory */
    public function serve(Request $request, TenantMedia $media, string $conversion = ''): BinaryFileResponse
    {
        $this->requireTenant();
        abort_unless($media->getTable() === tenancy()->tenant->table_prefix . '__media', 404);
        abort_unless($media->model_type === (new Letter())->getMorphClass(), 404);
        $letter = Letter::findOrFail($media->model_id);

        $public = $media->getCustomProperty('status') === TenantMedia::STATUS_PUBLISHED
            && $letter->status === Letter::PUBLISHED;

        if (!$public) {
            $bearer = $request->bearerToken() !== null;
            $user = $bearer ? Auth::guard('sanctum')->user() : $request->user();
            abort_unless($user && !$user->isDeactivated()
                && $user->getTable() === tenancy()->tenant->table_prefix . '__users'
                && ($bearer
                    ? in_array($user->role, ['admin', 'developer'], true)
                    : $user->can('manage-metadata')), 404);
        }

        abort_unless($conversion === '' || (in_array($conversion, self::CONVERSIONS, true)
            && $media->hasGeneratedConversion($conversion)), 404);

        $disk = Storage::disk($conversion === '' ? $media->disk : ($media->conversions_disk ?: $media->disk));
        $root = realpath(storage_path('app/public'));
        $path = realpath($disk->path($media->getLetterMediaPath($conversion)));
        // Reject symlinks escaping this media directory or the tenant root
        abort_unless($root && $path && is_file($path)
            && str_starts_with($path, $root . '/' . $media->id . '/'), 404);

        $response = response()->file($path, [
            'Cache-Control' => 'private, no-store',
            'Vary' => 'Cookie, Authorization',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->headers->remove('Last-Modified');

        return $response;
    }

    /** Reject media requests unless tenancy has been initialized */
    private function requireTenant(): void
    {
        abort_unless(tenancy()->initialized && tenancy()->tenant, 404);
    }
}
