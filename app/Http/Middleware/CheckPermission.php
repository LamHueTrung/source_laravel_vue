<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Tài khoản đã bị vô hiệu hóa.'], 403);
        }

        if (! $user->hasPermission($permission)) {
            return response()->json([
                'message' => 'Bạn không có quyền thực hiện thao tác này.',
                'required_permission' => $permission,
            ], 403);
        }

        return $next($request);
    }
}
