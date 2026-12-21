<?php

declare(strict_types=1);

namespace App\Core;

use App\Model\UtilisateurModel;

/**
 * Authentification et autorisations (utilisateur connecté / administrateur).
 *
 * L'identité de l'utilisateur est conservée en session sous forme d'un
 * tableau minimal (jamais le hash du mot de passe).
 *
 * @phpstan-type SessionUser array{id: int, nom: string, prenom: string, email: string, telephone: string, role: string}
 */
final class Auth
{
    public const ROLE_USER = 'USER';
    public const ROLE_ADMIN = 'ADMIN';

    private const SESSION_KEY = '_auth_user';

    /**
     * Tente de connecter un utilisateur à partir de son email et de son mot de passe.
     *
     * @param UtilisateurModel $users    Accès aux utilisateurs.
     * @param string           $email    Identifiant (adresse email).
     * @param string           $password Mot de passe en clair saisi.
     *
     * @return bool true si les identifiants sont corrects.
     */
    public static function attempt(UtilisateurModel $users, string $email, string $password): bool
    {
        $user = $users->findByEmail($email);
        // password_verify est appelé même si l'email est inconnu (hash factice)
        // pour limiter les différences de temps de réponse.
        $hash = $user['mot_de_passe'] ?? '$2y$10$usesomesillystringforsaltuOq0b8GkYJ2uYk3bYp7wC1fL6g1r1G';

        if (!password_verify($password, $hash) || $user === null) {
            return false;
        }

        Session::regenerate();
        Session::set(self::SESSION_KEY, [
            'id' => $user['id'],
            'nom' => $user['nom'],
            'prenom' => $user['prenom'],
            'email' => $user['email'],
            'telephone' => $user['telephone'],
            'role' => $user['role'],
        ]);

        return true;
    }

    /**
     * Déconnecte l'utilisateur courant.
     */
    public static function logout(): void
    {
        Session::destroy();
    }

    /**
     * Retourne l'utilisateur connecté, ou null pour un visiteur.
     *
     * @return SessionUser|null
     */
    public static function user(): ?array
    {
        $user = Session::get(self::SESSION_KEY);
        if (!is_array($user)
            || !isset($user['id'], $user['nom'], $user['prenom'], $user['email'], $user['telephone'], $user['role'])
            || !is_int($user['id']) || !is_string($user['nom']) || !is_string($user['prenom'])
            || !is_string($user['email']) || !is_string($user['telephone']) || !is_string($user['role'])) {
            return null;
        }

        return [
            'id' => $user['id'],
            'nom' => $user['nom'],
            'prenom' => $user['prenom'],
            'email' => $user['email'],
            'telephone' => $user['telephone'],
            'role' => $user['role'],
        ];
    }

    /**
     * Indique si un utilisateur est connecté.
     */
    public static function check(): bool
    {
        return self::user() !== null;
    }

    /**
     * Indique si l'utilisateur connecté est administrateur.
     */
    public static function isAdmin(): bool
    {
        $user = self::user();

        return $user !== null && $user['role'] === self::ROLE_ADMIN;
    }

    /**
     * Retourne l'identifiant de l'utilisateur connecté (null si visiteur).
     */
    public static function id(): ?int
    {
        $user = self::user();

        return $user['id'] ?? null;
    }
}
