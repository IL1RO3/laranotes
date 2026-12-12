<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtService
{
    public function issue(int $userId, string $scope, int $ttlMinutes): string
    {
        $now = time();

        return JWT::encode([
            'sub' => $userId,
            'scope' => $scope,
            'iat' => $now,
            'exp' => $now + $ttlMinutes * 60,
        ], $this->secret(), 'HS256');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function decode(string $token): ?array
    {
        try {
            return (array) JWT::decode($token, new Key($this->secret(), 'HS256'));
        } catch (\Throwable) {
            return null;
        }
    }

    private function secret(): string
    {
        $secret = (string) config('jwt.secret');

        if ($secret === '') {
            throw new \RuntimeException('JWT_SECRET is not configured.');
        }

        return $secret;
    }
}
