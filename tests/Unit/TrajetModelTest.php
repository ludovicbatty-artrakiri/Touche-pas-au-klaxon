<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\TrajetModel;
use DateTimeImmutable;
use PDOException;

/**
 * Tests du modèle Trajet : opérations d'écriture (create / update / delete)
 * et règle de sélection de la page d'accueil.
 */
final class TrajetModelTest extends DatabaseTestCase
{
    private TrajetModel $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->model = new TrajetModel($this->pdo);
    }

    /** @return array{agence_depart_id: int, agence_arrivee_id: int, date_depart: string, date_arrivee: string, places_total: int, places_dispo: int} */
    private function data(): array
    {
        return [
            'agence_depart_id' => 1,
            'agence_arrivee_id' => 2,
            'date_depart' => '2030-01-10 08:00:00',
            'date_arrivee' => '2030-01-10 10:00:00',
            'places_total' => 4,
            'places_dispo' => 3,
        ];
    }

    public function testCreateInsertsTripWithAuthor(): void
    {
        $id = $this->model->create($this->data(), 1);

        $this->assertGreaterThan(0, $id);
        $trajet = $this->model->find($id);
        $this->assertNotNull($trajet);
        $this->assertSame('Paris', $trajet['depart']);
        $this->assertSame('Lyon', $trajet['arrivee']);
        $this->assertSame('2030-01-10 08:00:00', $trajet['date_depart']);
        $this->assertSame(4, $trajet['places_total']);
        $this->assertSame(3, $trajet['places_dispo']);
        $this->assertSame(1, $trajet['auteur_id']);
        $this->assertSame('Martin', $trajet['auteur_nom']);
        $this->assertSame('0612345678', $trajet['auteur_telephone']);
    }

    public function testUpdateChangesValuesButNotAuthor(): void
    {
        $id = $this->model->create($this->data(), 1);

        $changes = $this->data();
        $changes['agence_arrivee_id'] = 3;
        $changes['places_dispo'] = 1;
        $this->assertTrue($this->model->update($id, $changes));

        $trajet = $this->model->find($id);
        $this->assertNotNull($trajet);
        $this->assertSame('Marseille', $trajet['arrivee']);
        $this->assertSame(1, $trajet['places_dispo']);
        $this->assertSame(1, $trajet['auteur_id'], "L'auteur ne doit jamais changer");
    }

    public function testUpdateReturnsFalseForUnknownTrip(): void
    {
        $this->assertFalse($this->model->update(9999, $this->data()));
    }

    public function testDeleteRemovesTrip(): void
    {
        $id = $this->model->create($this->data(), 1);

        $this->assertTrue($this->model->delete($id));
        $this->assertNull($this->model->find($id));
        $this->assertFalse($this->model->delete($id), 'Un second delete ne supprime rien');
    }

    public function testDatabaseRejectsSameDepartureAndArrival(): void
    {
        $data = $this->data();
        $data['agence_arrivee_id'] = 1;

        $this->expectException(PDOException::class);
        $this->model->create($data, 1);
    }

    public function testDatabaseRejectsArrivalBeforeDeparture(): void
    {
        $data = $this->data();
        $data['date_arrivee'] = '2030-01-10 07:00:00';

        $this->expectException(PDOException::class);
        $this->model->create($data, 1);
    }

    public function testDatabaseRejectsMoreAvailableThanTotalPlaces(): void
    {
        $data = $this->data();
        $data['places_dispo'] = 5;

        $this->expectException(PDOException::class);
        $this->model->create($data, 1);
    }

    public function testFindAvailableKeepsOnlyFutureTripsWithSeatsSortedByDeparture(): void
    {
        $now = new DateTimeImmutable('2030-01-05 12:00:00');
        $late = $this->insertTrajet(1, 2, '2030-01-09 09:00:00', '2030-01-09 11:00:00', 3, 2, 1);
        $soon = $this->insertTrajet(2, 3, '2030-01-06 09:00:00', '2030-01-06 11:00:00', 3, 1, 2);
        $this->insertTrajet(1, 3, '2030-01-07 09:00:00', '2030-01-07 11:00:00', 3, 0, 1);   // complet
        $this->insertTrajet(1, 2, '2030-01-04 09:00:00', '2030-01-04 11:00:00', 3, 2, 1);   // passé

        $ids = array_column($this->model->findAvailable($now), 'id');

        $this->assertSame([$soon, $late], $ids);
    }

    public function testFindAllReturnsEveryTrip(): void
    {
        $this->insertTrajet(1, 2, '2020-01-01 09:00:00', '2020-01-01 11:00:00', 3, 0, 1);
        $this->insertTrajet(1, 2, '2030-01-01 09:00:00', '2030-01-01 11:00:00', 3, 1, 2);

        $this->assertCount(2, $this->model->findAll());
        $this->assertSame(2, $this->model->count());
    }
}
