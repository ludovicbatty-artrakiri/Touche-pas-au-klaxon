<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Protection CSRF par jeton synchronisé en session.
 *
 * Chaque formulaire POST embarque un champ caché `_token` ; il est vérifié
 * côté serveur avant toute écriture.
 */
final class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    /**
     * Retourne le jeton de la session (généré à la première demande).
     */
    public static function token(): string
    {
        $token = Session::get(self::SESSION_KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    /**
     * Vérifie un jeton reçu avec celui de la session (comparaison à temps constant).
     *
     * @param string|null $submitted Jeton reçu dans le formulaire.
     */
    public static function isValid(?string $submitted): bool
    {
        $expected = Session::get(self::SESSION_KEY);

        return is_string($expected) && $expected !== ''
            && is_string($submitted) && hash_equals($expected, $submitted);
    }
}
