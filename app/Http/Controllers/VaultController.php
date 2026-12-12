<?php

namespace App\Http\Controllers;

use App\Models\Vault;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class VaultController extends Controller
{
    public function __construct(private readonly JwtService $jwt) {}

    public function setup(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $userId = $request->user()->id;

        if (Vault::where('user_id', $userId)->exists()) {
            return response()->json(['message' => 'Vault already exists.'], 409);
        }

        Vault::create([
            'user_id' => $userId,
            'password_hash' => Hash::make($data['password']),
        ]);

        return $this->unlocked($userId);
    }

    public function unlock(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string'],
        ]);

        $userId = $request->user()->id;
        $vault = Vault::where('user_id', $userId)->first();

        if ($vault === null || ! Hash::check($data['password'], $vault->password_hash)) {
            return response()->json(['message' => 'Invalid vault password.'], 401);
        }

        return $this->unlocked($userId);
    }

    private function unlocked(int $userId): JsonResponse
    {
        $ttl = (int) config('jwt.vault_ttl');

        return response()->json([
            'vault_token' => $this->jwt->issue($userId, 'vault', $ttl),
            'token_type' => 'Bearer',
            'expires_in' => $ttl * 60,
        ]);
    }
}
