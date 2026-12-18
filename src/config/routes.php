<?php

declare(strict_types=1);

use Bungalows\Controller\ReservationController;


Flight::route('GET /devis', [ReservationController::class, 'index']);
Flight::route('POST /devis', [ReservationController::class, 'devis']);
Flight::route('POST /reserver', [ReservationController::class, 'reserver']);
Flight::route('POST /annuler/@id', [ReservationController::class, 'annuler']);
Flight::route('POST /prochaine-arrivee', [ReservationController::class, 'prochaineArrivee']);
