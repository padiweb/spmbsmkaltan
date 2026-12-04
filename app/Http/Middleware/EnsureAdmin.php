<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Hanya role "admin" (bukan panitia biasa) yang boleh mengubah data master & pengguna. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Auth::user()?->isAdmin(), 403, 'Hanya administrator yang boleh mengakses halaman ini.');

        return $next($request);
    }
}
