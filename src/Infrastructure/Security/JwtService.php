<?php

namespace Jezebel\Infrastructure\Security;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Jezebel\Infrastructure\Config\ConfigService;

class JwtService
{
    private string $secretKey;
    private string $algorithm = 'HS256';

    public function __construct(ConfigService $configService)
    {
        $settings = $configService->getSettings();
        $this->secretKey = $settings['app']['secret'] ?? 'super-secret-jezebel-key';
    }

    public function generateToken(array $payload, int $expiry = 3600): string
    {
        $issuedAt = time();
        $expireAt = $issuedAt + $expiry;

        $payload = array_merge($payload, [
            'iat' => $issuedAt,
            'exp' => $expireAt,
        ]);

        return JWT::encode($payload, $this->secretKey, $this->algorithm);
    }

    public function validateToken(string $token): ?array
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secretKey, $this->algorithm));
            return (array)$decoded;
        } catch (\Exception) {
            return null;
        }
    }
}
