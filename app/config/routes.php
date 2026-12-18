<?php

declare(strict_types=1);

use App\Controller\AuthController;
use App\Controller\CategorieController;
use App\Controller\CommandePageController;
use App\Controller\CommandeController;
use App\Controller\DashboardController;
use App\Controller\HomeController;
use App\Controller\JournalController;
use App\Controller\CorbeilleController;
use App\Controller\ProduitController;
use App\Controller\StockController;
use App\Controller\UtilisateurAdminController;

/** @var \flight\net\Router $router */

$router->post('/', [HomeController::class, 'index']);