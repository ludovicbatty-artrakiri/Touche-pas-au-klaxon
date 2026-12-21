<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Model\UtilisateurModel;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Connexion et déconnexion.
 */
final class AuthController extends Controller
{
    private UtilisateurModel $users;

    /**
     * @param UtilisateurModel|null $users Modèle utilisateurs (injectable pour les tests).
     */
    public function __construct(?UtilisateurModel $users = null)
    {
        $this->users = $users ?? new UtilisateurModel(Database::getConnection());
    }

    /**
     * Affiche le formulaire de connexion.
     */
    public function showLogin(): Response
    {
        if (Auth::check()) {
            return $this->redirect('/');
        }

        return $this->render('auth/login', ['title' => 'Connexion', 'email' => '']);
    }

    /**
     * Traite le formulaire de connexion (email + mot de passe).
     *
     * @param Request $request Requête HTTP.
     */
    public function login(Request $request): Response
    {
        if (($invalid = $this->checkCsrf($request)) !== null) {
            return $invalid;
        }

        $email = $this->input($request, 'email');
        $password = $request->request->get('password', '');
        $password = is_string($password) ? $password : '';

        if (!Auth::attempt($this->users, $email, $password)) {
            // Message volontairement générique : ne pas révéler si l'email existe.
            Session::flash(Session::ERROR, 'Identifiant ou mot de passe incorrect.');

            return $this->render('auth/login', ['title' => 'Connexion', 'email' => $email], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $destination = Auth::isAdmin() ? '/admin' : '/';

        return $this->redirect($destination, 'Connexion réussie. Bienvenue !');
    }

    /**
     * Déconnecte l'utilisateur puis revient à l'accueil.
     *
     * @param Request $request Requête HTTP (jeton CSRF).
     */
    public function logout(Request $request): Response
    {
        if (($invalid = $this->checkCsrf($request)) !== null) {
            return $invalid;
        }

        Auth::logout();
        // La session est détruite : on en rouvre une pour porter le message flash.
        Session::start();
        Session::flash(Session::SUCCESS, 'Vous avez été déconnecté.');

        return $this->redirect('/');
    }
}
