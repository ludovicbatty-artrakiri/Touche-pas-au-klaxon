<?php

declare(strict_types=1);

namespace App\Core;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Contrôleur de base : rendu des vues, redirections et gardes d'accès.
 *
 * Tous les contrôleurs de l'application en héritent. Chaque action retourne
 * un objet `Response` que le routeur se charge d'envoyer.
 */
abstract class Controller
{
    /**
     * Rend une vue dans le layout et retourne la réponse HTTP.
     *
     * @param string               $template Nom du gabarit (ex. `trajet/index`).
     * @param array<string, mixed> $data     Variables de la vue.
     * @param int                  $status   Code HTTP.
     */
    protected function render(string $template, array $data = [], int $status = Response::HTTP_OK): Response
    {
        $data['flashes'] = Session::pullFlashes();
        $data['authUser'] = Auth::user();

        return new Response(View::render($template, $data), $status);
    }

    /**
     * Redirige vers une URL interne, avec un message flash optionnel.
     *
     * @param string      $path    Chemin interne (ex. `/`).
     * @param string|null $message Message flash à afficher sur la page cible.
     * @param string      $type    Type du message (voir {@see Session}).
     */
    protected function redirect(string $path, ?string $message = null, string $type = Session::SUCCESS): RedirectResponse
    {
        if ($message !== null) {
            Session::flash($type, $message);
        }

        return new RedirectResponse(View::url($path));
    }

    /**
     * Garde : exige un utilisateur connecté.
     *
     * @return RedirectResponse|null Redirection vers la connexion, ou null si l'accès est autorisé.
     */
    protected function requireLogin(): ?RedirectResponse
    {
        if (Auth::check()) {
            return null;
        }

        return $this->redirect('/connexion', 'Veuillez vous connecter pour accéder à cette page.', Session::INFO);
    }

    /**
     * Garde : exige un administrateur.
     *
     * @return RedirectResponse|null Redirection, ou null si l'accès est autorisé.
     */
    protected function requireAdmin(): ?RedirectResponse
    {
        if (!Auth::check()) {
            return $this->requireLogin();
        }
        if (!Auth::isAdmin()) {
            return $this->redirect('/', 'Accès réservé aux administrateurs.', Session::ERROR);
        }

        return null;
    }

    /**
     * Vérifie le jeton CSRF d'une requête d'écriture.
     *
     * @param Request $request Requête HTTP courante.
     *
     * @return RedirectResponse|null Redirection d'erreur, ou null si le jeton est valide.
     */
    protected function checkCsrf(Request $request): ?RedirectResponse
    {
        $token = $request->request->get('_token');
        if (Csrf::isValid(is_string($token) ? $token : null)) {
            return null;
        }

        return $this->redirect('/', 'Session expirée ou formulaire invalide. Veuillez recommencer.', Session::ERROR);
    }

    /**
     * Lit un champ texte de formulaire (chaîne vide si absent ou non textuel).
     *
     * @param Request $request Requête HTTP courante.
     * @param string  $key     Nom du champ.
     */
    protected function input(Request $request, string $key): string
    {
        $value = $request->request->get($key, '');

        return is_string($value) ? trim($value) : '';
    }

    /**
     * Page 404.
     */
    public function notFound(): Response
    {
        return $this->render('error', [
            'title' => 'Page introuvable',
            'message' => "La page demandée n'existe pas.",
        ], Response::HTTP_NOT_FOUND);
    }
}
