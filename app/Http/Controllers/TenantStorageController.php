<?php

namespace App\Http\Controllers;

use App\Services\LetterMediaAccess;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TenantStorageController extends Controller
{
    public function show(Request $request, string $path, LetterMediaAccess $access): BinaryFileResponse
    {
        abort_unless($request->hasValidSignature(), 401, 'Invalid or expired URL.');

        return $access->fromPath($request, $path);
    }
}
