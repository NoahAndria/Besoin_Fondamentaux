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
        $client = $this->clients->findByTel(trim($tel));
        if (!$client || !password_verify($password, $client['mdp_hash'])) {
            return null;
        }

        unset($client['mdp_hash']);
        return $client;
    }
}
