<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Peran
{
    public function handle(Request $request, Closure $next, string $peran)
    {
        abort_unless($request->user()->isActive && $request->user()->role === $peran, 403);

        return $next($request);
    }
}
