<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Database;
use App\Core\Session;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Classe de base des tests qui touchent à la base : repart d'un jeu de
 * données connu avant CHAQUE test (isolation totale) et réinitialise la session.
 *
 * Jeu de données :
 *  - agences      : 1 Paris, 2 Lyon, 3 Marseille
 *  - utilisateurs : 1 Martin Alexandre (USER), 2 Dubois Sophie (USER), 3 Admin (ADMIN)
 *    (mot de passe de tous : « secret123 »)
 */
abstract class DatabaseTestCase extends TestCase
{
    protected PDO $pdo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pdo = Database::getConnection();
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['trajets', 'utilisateurs', 'agences'] as $table) {
            $this->pdo->exec('TRUNCATE TABLE ' . $table);
        }
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

        $this->pdo->exec("INSERT INTO agences (nom) VALUES ('Paris'), ('Lyon'), ('Marseille')");

        $hash = password_hash('secret123', PASSWORD_BCRYPT, ['cost' => 4]);
        $insert = $this->pdo->prepare(
            'INSERT INTO utilisateurs (nom, prenom, telephone, email, mot_de_passe, role) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insert->execute(['Martin', 'Alexandre', '0612345678', 'alexandre.martin@email.fr', $hash, 'USER']);
        $insert->execute(['Dubois', 'Sophie', '0698765432', 'sophie.dubois@email.fr', $hash, 'USER']);
        $insert->execute(['Administrateur', 'Admin', '0600000000', 'admin@email.fr', $hash, 'ADMIN']);

        $_SESSION = [];
        $_POST = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        parent::tearDown();
    }

    /**
     * Insère directement un trajet en base (hors modèle) et retourne son identifiant.
     *
     * @param int    $depart   Agence de départ.
     * @param int    $arrivee  Agence d'arrivée.
     * @param string $dateDep  Date de départ `Y-m-d H:i:s`.
     * @param string $dateArr  Date d'arrivée `Y-m-d H:i:s`.
     * @param int    $total    Places totales.
     * @param int    $dispo    Places disponibles.
     * @param int    $auteur   Identifiant de l'auteur.
     */
    protected function insertTrajet(
        int $depart,
        int $arrivee,
        string $dateDep,
        string $dateArr,
        int $total,
        int $dispo,
        int $auteur
    ): int {
        $this->pdo->prepare(
            'INSERT INTO trajets (agence_depart_id, agence_arrivee_id, date_depart, date_arrivee, places_total, places_dispo, auteur_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$depart, $arrivee, $dateDep, $dateArr, $total, $dispo, $auteur]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Simule la connexion d'un utilisateur de test dans la session.
     *
     * @param int    $id   Identifiant en base.
     * @param string $role `USER` ou `ADMIN`.
     */
    protected function loginAs(int $id, string $role = 'USER'): void
    {
        Session::set('_auth_user', [
            'id' => $id,
            'nom' => 'Nom' . $id,
            'prenom' => 'Prenom' . $id,
            'email' => 'user' . $id . '@email.fr',
            'telephone' => '0600000000',
            'role' => $role,
        ]);
    }
}
