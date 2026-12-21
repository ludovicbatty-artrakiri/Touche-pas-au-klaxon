<?php

declare(strict_types=1);

/**
 * Point d'entrée unique (front controller) de l'application.
 *
 * Toutes les requêtes HTTP (hors fichiers statiques) arrivent ici :
 *  1. chargement de l'autoloader Composer et de la configuration `.env` ;
 *  2. démarrage de la session ;
 *  3. déclaration des routes (config/routes.php) puis exécution du routeur.
 */

use App\Core\Env;
use App\Core\Session;
use Buki\Router\Router;

$root = dirname(__DIR__);

require $root . '/vendor/autoload.php';

Env::load($root . '/.env');
date_default_timezone_set(Env::get('APP_TIMEZONE', 'Europe/Paris'));

// Le routeur calcule le chemin de la requête à partir du dossier courant :
// on le fixe sur public/ pour que l'application fonctionne aussi dans un sous-dossier.
chdir(__DIR__);

Session::start();

$router = new Router(['debug' => Env::get('APP_DEBUG', 'false') === 'true']);

/** @var callable(Router): void $registerRoutes */
$registerRoutes = require $root . '/config/routes.php';
$registerRoutes($router);

$router->run();
