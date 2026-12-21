<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Chargement et lecture de la configuration d'environnement.
 *
 * Les valeurs proviennent (par ordre de priorité) :
 *  1. des variables d'environnement réelles du serveur ;
 *  2. du fichier `.env` à la racine du projet.
 *
 * Classe volontairement minimaliste (sans dépendance externe) pour rester
 * réutilisable dans les autres sites de l'intranet.
 */
final class Env
{
    /** @var array<string, string> */
    private static array $values = [];

    /**
     * Charge un fichier de type `.env` (lignes CLE=valeur, `#` pour les commentaires).
     *
     * Un fichier absent n'est pas une erreur : on retombe alors sur les
     * variables d'environnement du serveur et sur les valeurs par défaut.
     *
     * @param string $path Chemin complet du fichier `.env`.
     */
    public static function load(string $path): void
    {
        if (!is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            self::$values[trim($key)] = trim(trim($value), "\"'");
        }
    }

    /**
     * Retourne la valeur d'une clé de configuration.
     *
     * @param string $key     Nom de la variable (ex. `DB_HOST`).
     * @param string $default Valeur retournée si la clé n'existe pas.
     */
    public static function get(string $key, string $default = ''): string
    {
        $real = getenv($key);
        if (is_string($real) && $real !== '') {
            return $real;
        }

        return self::$values[$key] ?? $default;
    }
}
