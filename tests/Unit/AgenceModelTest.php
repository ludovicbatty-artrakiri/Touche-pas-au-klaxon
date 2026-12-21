<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\AgenceModel;
use PDOException;

/**
 * Tests du modèle Agence : création, renommage, suppression et contraintes.
 */
final class AgenceModelTest extends DatabaseTestCase
{
    private AgenceModel $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->model = new AgenceModel($this->pdo);
    }

    public function testCreateAddsAgency(): void
    {
        $id = $this->model->create('Dijon');

        $this->assertGreaterThan(0, $id);
        $this->assertSame(['id' => $id, 'nom' => 'Dijon'], $this->model->find($id));
        $this->assertSame(4, $this->model->count());
    }

    public function testCreateRejectsDuplicateNameCaseInsensitive(): void
    {
        $this->expectException(PDOException::class);
        $this->model->create('paris');
    }

    public function testUpdateRenamesAgency(): void
    {
        $this->assertTrue($this->model->update(1, 'Paris Nord'));

        $agence = $this->model->find(1);
        $this->assertNotNull($agence);
        $this->assertSame('Paris Nord', $agence['nom']);
    }

    public function testUpdateReturnsFalseForUnknownAgency(): void
    {
        $this->assertFalse($this->model->update(9999, 'Nulle part'));
    }

    public function testDeleteRemovesUnusedAgency(): void
    {
        $this->assertTrue($this->model->delete(3));
        $this->assertNull($this->model->find(3));
        $this->assertFalse($this->model->delete(3));
    }

    public function testDeleteIsRejectedWhenATripUsesTheAgency(): void
    {
        $this->insertTrajet(1, 2, '2030-01-10 08:00:00', '2030-01-10 10:00:00', 3, 3, 1);

        $this->assertSame(1, $this->model->countTrajets(1));
        $this->assertSame(1, $this->model->countTrajets(2));
        $this->assertSame(0, $this->model->countTrajets(3));

        $this->expectException(PDOException::class);
        $this->model->delete(1);
    }

    public function testFindAllIsSortedAlphabetically(): void
    {
        $names = array_column($this->model->findAll(), 'nom');

        $this->assertSame(['Lyon', 'Marseille', 'Paris'], $names);
    }

    public function testFindByNameIgnoresCase(): void
    {
        $agence = $this->model->findByName('lyon');

        $this->assertNotNull($agence);
        $this->assertSame(2, $agence['id']);
        $this->assertNull($this->model->findByName('Atlantide'));
    }
}
