<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Accès centralisé à la session PHP et aux messages flash.
 *
 * Un message flash est écrit lors d'une requête (ex. après une écriture en
 * base) puis affiché UNE seule fois à la requête suivante (pattern
 * Post/Redirect/Get).
 */
final class Session
{
    private const FLASH_KEY = '_flash';

    /** Types de messages flash correspondant aux classes `alert-*` de Bootstrap. */
    public const SUCCESS = 'success';
    public const ERROR = 'danger';
    public const INFO = 'info';

    /**
     * Démarre la session si elle ne l'est pas déjà (cookie HttpOnly + SameSite).
     */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // En ligne de commande (tests), pas de cookie : $_SESSION sert de simple tableau.
        if (PHP_SAPI === 'cli') {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /**
     * Lit une valeur de session.
     *
     * @param string $key     Clé.
     * @param mixed  $default Valeur par défaut.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Écrit une valeur de session.
     *
     * @param string $key   Clé.
     * @param mixed  $value Valeur.
     */
    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    /**
     * Supprime une valeur de session.
     *
     * @param string $key Clé.
     */
    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Régénère l'identifiant de session (à faire à la connexion pour éviter la fixation de session).
     */
    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /**
     * Détruit entièrement la session (déconnexion).
     */
    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Enregistre un message flash pour la prochaine requête.
     *
     * @param string $type    {@see Session::SUCCESS}, {@see Session::ERROR} ou {@see Session::INFO}.
     * @param string $message Texte affiché à l'utilisateur.
     */
    public static function flash(string $type, string $message): void
    {
        $flashes = self::pullRaw();
        $flashes[] = ['type' => $type, 'message' => $message];
        $_SESSION[self::FLASH_KEY] = $flashes;
    }

    /**
     * Retourne puis efface les messages flash en attente.
     *
     * @return list<array{type: string, message: string}>
     */
    public static function pullFlashes(): array
    {
        $flashes = self::pullRaw();
        unset($_SESSION[self::FLASH_KEY]);

        return $flashes;
    }

    /**
     * Lit les messages flash sans les effacer.
     *
     * @return list<array{type: string, message: string}>
     */
    private static function pullRaw(): array
    {
        $raw = $_SESSION[self::FLASH_KEY] ?? [];
        if (!is_array($raw)) {
            return [];
        }

        $flashes = [];
        foreach ($raw as $item) {
            if (is_array($item) && isset($item['type'], $item['message'])
                && is_string($item['type']) && is_string($item['message'])) {
                $flashes[] = ['type' => $item['type'], 'message' => $item['message']];
            }
        }

        return $flashes;
    }
}
