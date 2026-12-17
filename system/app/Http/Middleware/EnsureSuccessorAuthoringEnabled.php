<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureSuccessorAuthoringEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('admission_engine.successor_authoring_enabled', false), 404);

        return $next($request);
    }
}
