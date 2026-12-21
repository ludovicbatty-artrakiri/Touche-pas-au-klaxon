<?php

declare(strict_types=1);

namespace App\Model;

/**
 * Accès aux utilisateurs (employés).
 *
 * Les employés proviennent du système RH : l'application ne les crée, ne les
 * modifie et ne les supprime jamais (lecture seule).
 *
 * @phpstan-type UtilisateurRow array{id: int, nom: string, prenom: string, telephone: string, email: string, mot_de_passe: string, role: string}
 */
class UtilisateurModel extends Model
{
    private const COLUMNS = 'id, nom, prenom, telephone, email, mot_de_passe, role';

    /**
     * Liste tous les utilisateurs, par ordre alphabétique.
     *
     * @return list<UtilisateurRow>
     */
    public function findAll(): array
    {
        $rows = $this->fetchAll('SELECT ' . self::COLUMNS . ' FROM utilisateurs ORDER BY nom, prenom');

        return array_map([$this, 'hydrate'], $rows);
    }

    /**
     * Recherche un utilisateur par identifiant.
     *
     * @param int $id Identifiant.
     *
     * @return UtilisateurRow|null
     */
    public function find(int $id): ?array
    {
        $row = $this->fetchOne('SELECT ' . self::COLUMNS . ' FROM utilisateurs WHERE id = ?', [$id]);

        return $row === null ? null : $this->hydrate($row);
    }

    /**
     * Recherche un utilisateur par adresse email (identifiant de connexion).
     *
     * @param string $email Adresse email.
     *
     * @return UtilisateurRow|null
     */
    public function findByEmail(string $email): ?array
    {
        $row = $this->fetchOne('SELECT ' . self::COLUMNS . ' FROM utilisateurs WHERE email = ?', [$email]);

        return $row === null ? null : $this->hydrate($row);
    }

    /**
     * Compte les utilisateurs (tableau de bord).
     */
    public function count(): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS total FROM utilisateurs');

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Convertit une ligne SQL brute en tableau typé.
     *
     * @param array<string, mixed> $row Ligne issue de la base.
     *
     * @return UtilisateurRow
     */
    private function hydrate(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'nom' => (string) $row['nom'],
            'prenom' => (string) $row['prenom'],
            'telephone' => (string) $row['telephone'],
            'email' => (string) $row['email'],
            'mot_de_passe' => (string) $row['mot_de_passe'],
            'role' => (string) $row['role'],
        ];
    }
}
