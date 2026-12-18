<?php

declare(strict_types=1);

namespace Bungalows\Controller;

use Bungalows\Base;
use Bungalows\Models\Reservation;

class ReservationController
{
    private Reservation $reservationModel;

    public function __construct()
    {
        $this->reservationModel = new Reservation(Base::ouvrir());
    }

    public function index(): void
    {
        $reservations = $this->reservationModel->getAll();
        echo json_encode($reservations);
    }
}