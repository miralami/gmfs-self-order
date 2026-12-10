<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allow a staff page only to the listed roles, e.g. `peran:cashier`.
 * Fails closed: a user with any other role gets 403.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_if($user === null || ! in_array($user->role, $roles, true), 403, 'Halaman ini bukan untuk peran Anda.');
        abort_if($user->is_active === false, 403, 'Akun ini sudah dinonaktifkan pengelola.');

        return $next($request);
    }
}
