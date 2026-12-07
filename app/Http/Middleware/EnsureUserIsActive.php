<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();
            if (isset($user->is_active) && $user->is_active === false) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json(['error' => 'Cuenta inactivada temporalmente por un Administrador.'], 403);
                }

                return redirect()->route('login')->withErrors([
                    'email' => 'Tu cuenta se encuentra temporalmente inactiva. Consultá con un Administrador del consultorio para rehabilitarla.',
                ]);
            }
        }

        return $next($request);
    }
}
