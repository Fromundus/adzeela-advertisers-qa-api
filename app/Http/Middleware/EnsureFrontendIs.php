<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureFrontendIs
{
    protected $allowedFrontend;

    public function handle(Request $request, Closure $next, $frontend)
    {
        $requestedFrontend = $request->header('X-Frontend');

        if ($requestedFrontend !== $frontend) {
            return response()->json(['error' => 'Unauthorized frontend access'], 403);
        }

        return $next($request);
    }
}
