<?php

namespace app\models;

class Reservation
{
    public const TABLE = 'reservation';

    public $id = null;
    public $id_reserveur;
    public $id_depart;
    public $nombre_places = 1;
    public $confirmation_token = null;
    public $dateReservation;
    public $statut = 'envoye';
}
