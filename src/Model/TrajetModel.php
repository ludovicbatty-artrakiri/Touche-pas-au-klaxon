<?php

declare(strict_types=1);

namespace App\Model;

use DateTimeImmutable;

/**
 * Accès aux trajets de covoiturage.
 *
 * Les lectures retournent les trajets enrichis du nom des agences et des
 * coordonnées de l'auteur (la « personne à contacter »).
 *
 * @phpstan-type TrajetRow array{
 *     id: int,
 *     agence_depart_id: int,
 *     agence_arrivee_id: int,
 *     depart: string,
 *     arrivee: string,
 *     date_depart: string,
 *     date_arrivee: string,
 *     places_total: int,
 *     places_dispo: int,
 *     auteur_id: int,
 *     auteur_nom: string,
 *     auteur_prenom: string,
 *     auteur_telephone: string,
 *     auteur_email: string
 * }
 * @phpstan-type TrajetData array{
 *     agence_depart_id: int,
 *     agence_arrivee_id: int,
 *     date_depart: string,
 *     date_arrivee: string,
 *     places_total: int,
 *     places_dispo: int
 * }
 */
class TrajetModel extends Model
{
    /** Format des dates stockées (DATETIME MySQL). */
    public const DB_DATETIME = 'Y-m-d H:i:s';

    private const SELECT = <<<'SQL'
        SELECT t.id, t.agence_depart_id, t.agence_arrivee_id,
               ad.nom AS depart, aa.nom AS arrivee,
               t.date_depart, t.date_arrivee, t.places_total, t.places_dispo,
               t.auteur_id,
               u.nom AS auteur_nom, u.prenom AS auteur_prenom,
               u.telephone AS auteur_telephone, u.email AS auteur_email
        FROM trajets t
        JOIN agences ad ON ad.id = t.agence_depart_id
        JOIN agences aa ON aa.id = t.agence_arrivee_id
        JOIN utilisateurs u ON u.id = t.auteur_id
        SQL;

    /**
     * Trajets à afficher sur la page d'accueil : départ à venir et au moins
     * une place disponible, triés par date de départ croissante.
     *
     * @param DateTimeImmutable $now Instant de référence (injecté pour les tests).
     *
     * @return list<TrajetRow>
     */
    public function findAvailable(DateTimeImmutable $now): array
    {
        $rows = $this->fetchAll(
            self::SELECT . ' WHERE t.places_dispo > 0 AND t.date_depart > ? ORDER BY t.date_depart ASC, t.id ASC',
            [$now->format(self::DB_DATETIME)]
        );

        return array_map([$this, 'hydrate'], $rows);
    }

    /**
     * Tous les trajets (administration), les plus proches d'abord.
     *
     * @return list<TrajetRow>
     */
    public function findAll(): array
    {
        $rows = $this->fetchAll(self::SELECT . ' ORDER BY t.date_depart ASC, t.id ASC');

        return array_map([$this, 'hydrate'], $rows);
    }

    /**
     * Recherche un trajet par identifiant.
     *
     * @param int $id Identifiant.
     *
     * @return TrajetRow|null
     */
    public function find(int $id): ?array
    {
        $row = $this->fetchOne(self::SELECT . ' WHERE t.id = ?', [$id]);

        return $row === null ? null : $this->hydrate($row);
    }

    /**
     * Crée un trajet.
     *
     * @param TrajetData $data     Données validées (voir {@see \App\Validation\TrajetValidator}).
     * @param int        $auteurId Identifiant de l'utilisateur qui propose le trajet.
     *
     * @return int Identifiant du trajet créé.
     */
    public function create(array $data, int $auteurId): int
    {
        $this->execute(
            'INSERT INTO trajets (agence_depart_id, agence_arrivee_id, date_depart, date_arrivee, places_total, places_dispo, auteur_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $data['agence_depart_id'],
                $data['agence_arrivee_id'],
                $data['date_depart'],
                $data['date_arrivee'],
                $data['places_total'],
                $data['places_dispo'],
                $auteurId,
            ]
        );

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Modifie un trajet (l'auteur ne change jamais).
     *
     * @param int        $id   Identifiant du trajet.
     * @param TrajetData $data Données validées.
     *
     * @return bool true si le trajet existe (même si aucune valeur n'a changé).
     */
    public function update(int $id, array $data): bool
    {
        $this->execute(
            'UPDATE trajets
                SET agence_depart_id = ?, agence_arrivee_id = ?, date_depart = ?, date_arrivee = ?,
                    places_total = ?, places_dispo = ?
              WHERE id = ?',
            [
                $data['agence_depart_id'],
                $data['agence_arrivee_id'],
                $data['date_depart'],
                $data['date_arrivee'],
                $data['places_total'],
                $data['places_dispo'],
                $id,
            ]
        );

        return $this->find($id) !== null;
    }

    /**
     * Supprime un trajet.
     *
     * @param int $id Identifiant.
     *
     * @return bool true si une ligne a été supprimée.
     */
    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM trajets WHERE id = ?', [$id]) > 0;
    }

    /**
     * Compte les trajets (tableau de bord).
     */
    public function count(): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS total FROM trajets');

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Convertit une ligne SQL brute en tableau typé.
     *
     * @param array<string, mixed> $row Ligne issue de la base.
     *
     * @return TrajetRow
     */
    private function hydrate(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'agence_depart_id' => (int) $row['agence_depart_id'],
            'agence_arrivee_id' => (int) $row['agence_arrivee_id'],
            'depart' => (string) $row['depart'],
            'arrivee' => (string) $row['arrivee'],
            'date_depart' => (string) $row['date_depart'],
            'date_arrivee' => (string) $row['date_arrivee'],
            'places_total' => (int) $row['places_total'],
            'places_dispo' => (int) $row['places_dispo'],
            'auteur_id' => (int) $row['auteur_id'],
            'auteur_nom' => (string) $row['auteur_nom'],
            'auteur_prenom' => (string) $row['auteur_prenom'],
            'auteur_telephone' => (string) $row['auteur_telephone'],
            'auteur_email' => (string) $row['auteur_email'],
        ];
    }
}
