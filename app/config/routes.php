<?php

declare(strict_types=1);

use App\Controller\DevisController;


/** @var \flight\net\Router $router */

$router->post('/devis', [DevisController::class, 'index']);