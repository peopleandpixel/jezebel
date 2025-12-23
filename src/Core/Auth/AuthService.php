<?php

namespace Jezebel\Core\Auth;

use PDO;

class AuthService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function authenticate(string $username, string $password): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE username = :username');
        $stmt->execute(['username' => $username]);
        $data = $stmt->fetch();

        if (!$data) {
            return null;
        }

        if (!password_verify($password, $data['password_hash'])) {
            return null;
        }

        return new User(
            (int)$data['id'],
            $data['username'],
            $data['role'],
            $data['extension'] ?? null,
            isset($data['tenant_id']) ? (int)$data['tenant_id'] : null
        );
    }

    public function findById(int $id): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $data = $stmt->fetch();

        if (!$data) {
            return null;
        }

        return new User(
            (int)$data['id'],
            $data['username'],
            $data['role'],
            $data['extension'] ?? null,
            isset($data['tenant_id']) ? (int)$data['tenant_id'] : null
        );
    }

    public function updateRememberToken(int $userId, ?string $token): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET remember_token = :token WHERE id = :userId');
        $stmt->execute(['token' => $token, 'userId' => $userId]);
    }

    public function verifyRememberToken(string $token): ?User
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE remember_token = :token');
        $stmt->execute(['token' => $token]);
        $data = $stmt->fetch();

        if (!$data) {
            return null;
        }

        return new User(
            (int)$data['id'],
            $data['username'],
            $data['role'],
            $data['extension'] ?? null,
            isset($data['tenant_id']) ? (int)$data['tenant_id'] : null
        );
    }
}
