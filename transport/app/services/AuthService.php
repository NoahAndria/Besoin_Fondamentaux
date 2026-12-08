<?php

namespace app\services;

use app\repositories\UserRepository;

class AuthService
{
    private UserRepository $users;

    public function __construct(UserRepository $users)
    {
        $this->users = $users;
    }

    public function authenticate(string $email, string $password): ?array
    {
        $user = $this->users->findByEmail(trim($email));
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }
        if (!$user['active']) {
            throw new \DomainException('Compte inactif, contactez votre admin.');
        }

        unset($user['password_hash']);
        return $user;
    }
}
