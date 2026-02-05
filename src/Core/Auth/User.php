<?php

namespace Jezebel\Core\Auth;

class User
{
    public function __construct(
        public readonly int $id,
        public readonly string $username,
        public readonly string $role,
        public readonly ?string $extension = null,
        public readonly ?int $tenantId = null,
        public readonly ?string $passwordHash = null,
        public readonly ?string $twoFactorSecret = null,
        public readonly bool $twoFactorEnabled = false
    ) {
    }
}
