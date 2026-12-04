<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Services\LetterMediaAccess;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImageController extends Controller
{
    public function __invoke(Request $request, Letter $letter, string $imageId, LetterMediaAccess $access): BinaryFileResponse
    {
        $image = $letter->media()->findOrFail($imageId);
        $conversion = !$request->has('size') || $request->query('size') === 'thumb'
            ? 'thumb'
            : (config('hiko.show_watermark') ? 'watermark' : '');
        if ($conversion && !$image->hasGeneratedConversion($conversion)) {
            $conversion = '';
        }

        return $access->serve($request, $image, $conversion);
    }
}
