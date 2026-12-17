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

        if (! $user || ! $user->isGenerus()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'code' => 'forbidden',
                    'message' => 'Akses portal hanya untuk Generus.',
                ], 403);
            }

            abort(403, 'Akses portal hanya untuk Generus.');
        }

        if (! (bool) $user->is_active) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'code' => 'inactive_account',
                    'message' => 'Akun Anda tidak aktif.',
                ], 403);
            }

            abort(403, 'Akun Anda tidak aktif.');
        }

        $hasGenerus = $user->generus()->exists();
        $isInvalidPage = $request->routeIs('generus.akun-tidak-valid');

        if (! $hasGenerus && ! $isInvalidPage) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'code' => 'no_generus',
                    'message' => 'Akun belum terhubung ke data Generus.',
                ], 403);
            }

            return redirect()->route('generus.akun-tidak-valid');
        }

        if ($hasGenerus && $isInvalidPage) {
            return redirect()->route('generus.dashboard');
        }

        return $next($request);
    }
}
