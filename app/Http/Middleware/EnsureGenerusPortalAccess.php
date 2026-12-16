<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGenerusPortalAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user && $user->isGenerus(), 403, 'Akses portal hanya untuk Generus.');
        abort_unless((bool) $user->is_active, 403, 'Akun Anda tidak aktif.');

        $hasGenerus = $user->generus()->exists();
        $isInvalidPage = $request->routeIs('generus.akun-tidak-valid');

        if (! $hasGenerus && ! $isInvalidPage) {
            return redirect()->route('generus.akun-tidak-valid');
        }

        if ($hasGenerus && $isInvalidPage) {
            return redirect()->route('generus.dashboard');
        }

        return $next($request);
    }
}
