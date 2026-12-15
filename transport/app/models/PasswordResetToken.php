<?php

namespace app\models;

class PasswordResetToken
{
    public const TABLE = 'password_reset_token';

    public $id = null;
    public $user_id;
    public $token_hash;
    public $expires_at;
    public $used_at = null;
}
