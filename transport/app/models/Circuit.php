<?php

namespace app\models;

class Circuit
{
    public const TABLE = 'circuit';

    public $id = null;
    public $label;
    public $duree_estimee_minutes;
    public $prix_ar;
    public $deleted_at = null;
}
