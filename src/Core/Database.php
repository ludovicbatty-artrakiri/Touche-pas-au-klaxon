<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

/**
 * Fabrique et conteneur de la connexion PDO (MySQL / MariaDB).
 *
 * Une seule connexion est partagée par requête HTTP. Les tests peuvent
 * injecter leur propre connexion avec {@see Database::setConnection()}.
 */
final class Database
{
    private static ?PDO $connection = null;

    /**
     * Retourne la connexion partagée (créée à la première demande).
     *
     * Les paramètres proviennent de {@see Env} : DB_HOST, DB_PORT, DB_NAME,
     * DB_USER et DB_PASSWORD.
     *
     * @throws \PDOException Si la connexion échoue.
     */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            self::$connection = self::create(
                Env::get('DB_HOST', '127.0.0.1'),
                Env::get('DB_PORT', '3306'),
                Env::get('DB_NAME', 'touche_pas_au_klaxon'),
                Env::get('DB_USER', 'root'),
                Env::get('DB_PASSWORD', '')
            );
        }

        return self::$connection;
    }

    /**
     * Remplace la connexion partagée (utile pour les tests).
     *
     * @param PDO|null $connection Nouvelle connexion, ou null pour réinitialiser.
     */
    public static function setConnection(?PDO $connection): void
    {
        self::$connection = $connection;
    }

    /**
     * Crée une connexion PDO configurée de façon sûre :
     * exceptions sur erreur, requêtes préparées natives, jeu de caractères utf8mb4.
     *
     * @param string $host     Hôte du serveur de base de données.
     * @param string $port     Port TCP.
     * @param string $name     Nom de la base.
     * @param string $user     Utilisateur.
     * @param string $password Mot de passe.
     */
    public static function create(string $host, string $port, string $name, string $user, string $password): PDO
    {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);

        return new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
