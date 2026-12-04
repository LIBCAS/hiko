<?php

namespace App\Http\Controllers;

use App\Services\LetterMediaAccess;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LetterMediaController extends Controller
{
    /** Serve /storage/{tenantPrefix}/{path} after matching the hostname's tenant and checking media access */
    public function show(Request $request, string $tenantPrefix, string $path, LetterMediaAccess $access): BinaryFileResponse
    {
        abort_unless($tenantPrefix === tenancy()->tenant->table_prefix, 404);

        return $access->fromPath($request, $path);
    }

    /** Serve legacy /tenancy/assets/{path} URLs through media access checks */
    public function asset(Request $request, string $path, LetterMediaAccess $access): BinaryFileResponse
    {
        return $access->fromPath($request, $path);
    }
}
