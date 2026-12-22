<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountCanAuthenticate
{
    /**
     * 無効化またはログイン失敗回数超過のセッションを破棄する。
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $userId = $request->session()->get($guard->getName());

        if ($userId) {
            $account = User::query()->find($userId);
            if ($account && ! $account->canAuthenticate()) {
                $guard->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $message = __('auth.inactive');

                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 401);
                }

                return redirect()->route('login')->withErrors(['email' => $message]);
            }
        }

        return $next($request);
    }
}
