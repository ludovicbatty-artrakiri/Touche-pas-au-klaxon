<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\UtilisateurModel;

/**
 * Tests du modèle Utilisateur (lecture seule : les employés viennent du SI RH).
 */
final class UtilisateurModelTest extends DatabaseTestCase
{
    public function testFindByEmail(): void
    {
        $model = new UtilisateurModel($this->pdo);

        $user = $model->findByEmail('sophie.dubois@email.fr');

        $this->assertNotNull($user);
        $this->assertSame('Dubois', $user['nom']);
        $this->assertSame('USER', $user['role']);
        $this->assertNull($model->findByEmail('inconnu@email.fr'));
    }

    public function testFindAllAndCount(): void
    {
        $model = new UtilisateurModel($this->pdo);

        $this->assertCount(3, $model->findAll());
        $this->assertSame(3, $model->count());
        $this->assertSame('ADMIN', $model->find(3)['role'] ?? null);
    }
}
