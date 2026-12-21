<?php

declare(strict_types=1);

namespace App\Model;

use PDO;

/**
 * Classe de base des modèles : porte la connexion PDO et fournit des
 * utilitaires de lecture typés.
 *
 * Tous les accès SQL de l'application utilisent des requêtes préparées.
 */
abstract class Model
{
    /**
     * @param PDO $pdo Connexion à la base (injectée : facilite les tests).
     */
    public function __construct(protected PDO $pdo)
    {
    }

    /**
     * Exécute une requête de lecture et retourne toutes les lignes.
     *
     * @param string                          $sql    Requête SQL (paramètres nommés ou `?`).
     * @param array<string, scalar|null>|list<scalar|null> $params Paramètres liés.
     *
     * @return list<array<string, mixed>>
     */
    protected function fetchAll(string $sql, array $params = []): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        /** @var list<array<string, mixed>> $rows */
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        return $rows;
    }

    /**
     * Exécute une requête de lecture et retourne la première ligne (ou null).
     *
     * @param string                          $sql    Requête SQL.
     * @param array<string, scalar|null>|list<scalar|null> $params Paramètres liés.
     *
     * @return array<string, mixed>|null
     */
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $rows = $this->fetchAll($sql, $params);

        return $rows[0] ?? null;
    }

    /**
     * Exécute une requête d'écriture et retourne le nombre de lignes affectées.
     *
     * @param string                          $sql    Requête SQL.
     * @param array<string, scalar|null>|list<scalar|null> $params Paramètres liés.
     */
    protected function execute(string $sql, array $params = []): int
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->rowCount();
    }
}
