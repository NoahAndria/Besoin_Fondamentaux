<?php

namespace app\models;

class Task
{
    public const TABLE = 'tasks';

    public $id = null;
    public $title;
    public $deleted_at = null;
}
