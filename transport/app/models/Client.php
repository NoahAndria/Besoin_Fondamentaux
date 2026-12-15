<?php

namespace app\models;

class Client
{
    public const TABLE = 'client';

    public $id = null;
    public $nom;
    public $tel;
    public $mdp_hash;
    public $mail = null;
}
