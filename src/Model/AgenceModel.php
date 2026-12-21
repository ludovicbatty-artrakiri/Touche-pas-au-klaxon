<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Accès aux agences (villes). Seul l'administrateur peut les modifier.
 *
 * @phpstan-type AgenceRow array{id: int, nom: string}
 */
class AgenceModel extends Model
{
    /**
     * Liste les agences par ordre alphabétique.
     *
     * @return list<AgenceRow>
     */
    public function findAll(): array
    {
        $rows = $this->fetchAll('SELECT id, nom FROM agences ORDER BY nom');

        return array_map([$this, 'hydrate'], $rows);
    }

    /**
     * Recherche une agence par identifiant.
     *
     * @param int $id Identifiant.
     *
     * @return AgenceRow|null
     */
    public function find(int $id): ?array
    {
        $row = $this->fetchOne('SELECT id, nom FROM agences WHERE id = ?', [$id]);

        return $row === null ? null : $this->hydrate($row);
    }

    /**
     * Recherche une agence par nom (comparaison insensible à la casse).
     *
     * @param string $nom Nom de l'agence.
     *
     * @return AgenceRow|null
     */
    public function findByName(string $nom): ?array
    {
        $row = $this->fetchOne('SELECT id, nom FROM agences WHERE nom = ?', [$nom]);

        return $row === null ? null : $this->hydrate($row);
    }

    /**
     * Crée une agence.
     *
     * @param string $nom Nom (unique).
     *
     * @return int Identifiant de la nouvelle agence.
     *
     * @throws \PDOException Si le nom existe déjà (contrainte d'unicité).
     */
    public function create(string $nom): int
    {
        $this->execute('INSERT INTO agences (nom) VALUES (?)', [$nom]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Renomme une agence.
     *
     * @param int    $id  Identifiant.
     * @param string $nom Nouveau nom.
     *
     * @return bool true si une ligne a été modifiée.
     */
    public function update(int $id, string $nom): bool
    {
        return $this->execute('UPDATE agences SET nom = ? WHERE id = ?', [$nom, $id]) > 0;
    }

    /**
     * Supprime une agence (refusé par la base si des trajets l'utilisent).
     *
     * @param int $id Identifiant.
     *
     * @return bool true si une ligne a été supprimée.
     *
     * @throws \PDOException Si l'agence est référencée par un trajet.
     */
    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM agences WHERE id = ?', [$id]) > 0;
    }

    /**
     * Compte les trajets (départ ou arrivée) qui utilisent l'agence.
     *
     * @param int $id Identifiant de l'agence.
     */
    public function countTrajets(int $id): int
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM trajets WHERE agence_depart_id = ? OR agence_arrivee_id = ?',
            [$id, $id]
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Compte les agences (tableau de bord).
     */
    public function count(): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS total FROM agences');

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Convertit une ligne SQL brute en tableau typé.
     *
     * @param array<string, mixed> $row Ligne issue de la base.
     *
     * @return AgenceRow
     */
    private function hydrate(array $row): array
    {
        return ['id' => (int) $row['id'], 'nom' => (string) $row['nom']];
    }
}
