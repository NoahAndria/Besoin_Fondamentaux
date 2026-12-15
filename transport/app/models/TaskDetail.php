<?php

namespace app\models;

class TaskDetail
{
    public const TABLE = 'task_details';

    public $id = null;
    public $task_id;
    public $description;
    public $completion_date = null;
}
