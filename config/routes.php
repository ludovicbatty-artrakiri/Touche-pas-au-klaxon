<?php

declare(strict_types=1);

use App\Controller\AdminController;
use App\Controller\AuthController;
use App\Controller\TrajetController;
use Buki\Router\Router;
use Symfony\Component\HttpFoundation\Request;

/**
 * Déclaration de toutes les routes de l'application.
 *
 * Les routes pointent vers des fonctions anonymes qui instancient le
 * contrôleur à la demande (la connexion à la base n'est ouverte que si la
 * route correspondante est réellement appelée).
 *
 * Paramètres d'URL : `:id` = entier. Ils sont transmis dans l'ordre aux
 * paramètres de la fonction ; `Request $request` est injectée par le routeur.
 *
 * Attention : le routeur donne priorité aux routes déclarées en DERNIER.
 *
 * @param Router $router Routeur izniburak/router.
 */
return static function (Router $router): void {
    // --- Public ---------------------------------------------------------
    $router->get('/', fn () => (new TrajetController())->index());

    // --- Authentification -----------------------------------------------
    $router->get('/connexion', fn () => (new AuthController())->showLogin());
    $router->post('/connexion', fn (Request $request) => (new AuthController())->login($request));
    $router->post('/deconnexion', fn (Request $request) => (new AuthController())->logout($request));

    // --- Trajets (utilisateur connecté, auteur du trajet) ----------------
    $router->get('/trajets/creer', fn () => (new TrajetController())->create());
    $router->post('/trajets', fn (Request $request) => (new TrajetController())->store($request));
    $router->get('/trajets/:id/modifier', fn (string $id) => (new TrajetController())->edit($id));
    $router->post('/trajets/:id/modifier', fn (Request $request, string $id) => (new TrajetController())->update($request, $id));
    $router->post('/trajets/:id/supprimer', fn (Request $request, string $id) => (new TrajetController())->delete($request, $id));

    // --- Administration --------------------------------------------------
    $router->get('/admin', fn () => (new AdminController())->dashboard());
    $router->get('/admin/utilisateurs', fn () => (new AdminController())->users());

    $router->get('/admin/agences', fn () => (new AdminController())->agences());
    $router->get('/admin/agences/creer', fn () => (new AdminController())->createAgence());
    $router->post('/admin/agences', fn (Request $request) => (new AdminController())->storeAgence($request));
    $router->get('/admin/agences/:id/modifier', fn (string $id) => (new AdminController())->editAgence($id));
    $router->post('/admin/agences/:id/modifier', fn (Request $request, string $id) => (new AdminController())->updateAgence($request, $id));
    $router->post('/admin/agences/:id/supprimer', fn (Request $request, string $id) => (new AdminController())->deleteAgence($request, $id));

    $router->get('/admin/trajets', fn () => (new AdminController())->trajets());
    $router->post('/admin/trajets/:id/supprimer', fn (Request $request, string $id) => (new AdminController())->deleteTrajet($request, $id));

    // --- Pages d'erreur ----------------------------------------------------
    $router->notFound(fn () => (new \App\Controller\ErrorController())->notFound());
    $router->error(function (Request $request, \Symfony\Component\HttpFoundation\Response $response, \Throwable $e) {
        error_log('[klaxon] ' . $e::class . ': ' . $e->getMessage());

        return (new \App\Controller\ErrorController())->serverError();
    });
};
