<?php

namespace app\services;

use app\repositories\ClientRepository;

class ClientAuthService
{
    private ClientRepository $clients;

    public function __construct(ClientRepository $clients)
    {
        $this->clients = $clients;
    }

    public function authenticate(string $tel, string $password): ?array
    {
        $tel = trim($tel);
        $client = $this->clients->findByTel($tel);
        if (!$client && ($normalized = self::normalizeTel($tel)) !== null && $normalized !== $tel) {
            $client = $this->clients->findByTel($normalized);
        }
        if (!$client || !password_verify($password, $client['mdp_hash'])) {
            return null;
        }

        unset($client['mdp_hash']);
        return $client;
    }

    public static function normalizeTel(string $tel): ?string
    {
        $tel = str_replace([' ', '-', '.', '(', ')'], '', trim($tel));
        if (preg_match('/\A(?:\+261|00261)([0-9]{9})\z/', $tel, $matches)) {
            return '0' . $matches[1];
        }
        if (str_starts_with($tel, '00')) {
            $tel = '+' . substr($tel, 2);
        }
        return preg_match('/\A\+?[0-9]{7,15}\z/', $tel) === 1 ? $tel : null;
    }
}
