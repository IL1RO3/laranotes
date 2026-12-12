<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateJwt
{
    public function __construct(private readonly JwtService $jwt) {}

    public function handle(Request $request, Closure $next, string $scope = 'access'): Response
    {
        $token = $request->bearerToken();
        $payload = $token !== null ? $this->jwt->decode($token) : null;

        if ($payload === null || ($payload['scope'] ?? null) !== $scope) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $user = User::find($payload['sub'] ?? null);

        if ($user === null) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
