<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsTheUser
{
    /**
     * 受信リクエストの処理
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        // 登録者は役割の追加割り当てがなくても、メール認証後に User 権限を持つ。
        if (! $user || ! $user->hasVerifiedEmail()) {
            abort(403, 'Unauthorized');
        }

        return $next($request);
    }

}

