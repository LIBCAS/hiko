<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PrivateMediaResponse
{
    /** Prevent media caching, vary responses by credentials, and disable MIME sniffing */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->setVary(['Cookie', 'Authorization'], false);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
