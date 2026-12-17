<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnabledAccount
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()->enabled) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Tài khoản đang tạm khóa.']);
        }

        return $next($request);
    }
}
