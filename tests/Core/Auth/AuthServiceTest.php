<?php

namespace Jezebel\Tests\Core\Auth;

use Jezebel\Core\Auth\AuthService;
use Jezebel\Core\Auth\User;
use PHPUnit\Framework\TestCase;
use PDO;

class AuthServiceTest extends TestCase
{
    private PDO $pdo;
    private AuthService $authService;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $this->pdo->exec("CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE,
            password_hash TEXT,
            role TEXT,
            remember_token TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $this->authService = new AuthService($this->pdo);
    }

    public function testAuthenticateSuccess(): void
    {
        $password = 'password123';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $this->pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
        $stmt->execute(['testuser', $hash, 'admin']);

        $user = $this->authService->authenticate('testuser', $password);

        $this->assertInstanceOf(User::class, $user);
        $this->assertEquals('testuser', $user->username);
        $this->assertEquals('admin', $user->role);
    }

    public function testAuthenticateFailureInvalidPassword(): void
    {
        $hash = password_hash('password123', PASSWORD_DEFAULT);
        
        $stmt = $this->pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
        $stmt->execute(['testuser', $hash, 'admin']);

        $user = $this->authService->authenticate('testuser', 'wrongpassword');

        $this->assertNull($user);
    }

    public function testAuthenticateFailureInvalidUser(): void
    {
        $user = $this->authService->authenticate('nonexistent', 'password');
        $this->assertNull($user);
    }

    public function testVerifyRememberToken(): void
    {
        $token = 'some_random_token';
        $stmt = $this->pdo->prepare("INSERT INTO users (username, password_hash, role, remember_token) VALUES (?, ?, ?, ?)");
        $stmt->execute(['testuser', 'hash', 'user', $token]);

        $user = $this->authService->verifyRememberToken($token);

        $this->assertInstanceOf(User::class, $user);
        $this->assertEquals('testuser', $user->username);
    }
}
