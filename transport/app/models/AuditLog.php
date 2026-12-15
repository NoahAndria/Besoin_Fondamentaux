<?php

namespace app\models;

class AuditLog
{
    public const TABLE = 'AuditLog';

    public $id = null;
    public $action_code;
    public $acteur_id = null;
    public $cible_type = null;
    public $cible_id = null;
    // SQLite supplies the UTC timestamp when the row is inserted.
    public $date_action;
}
