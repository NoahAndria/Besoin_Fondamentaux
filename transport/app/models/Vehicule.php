<?php

namespace app\models;

class Vehicule
{
    public const TABLE = 'vehicule';

    public $id = null;
    public $immatriculation;
    public $id_marque;
    public $id_categorie;
    public $wifi = 0;
    public $disponible = 1;
    public $nombre_places = null;
    public $deleted_at = null;
}
