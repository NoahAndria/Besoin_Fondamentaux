<?php

namespace app\models;

class User
{
    public const TABLE = 'users';

    public $id = null;
    public $email;
    public $password_hash;
    public $active = 1;
    public $role_id;
}
