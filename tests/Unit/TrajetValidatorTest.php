<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\AgenceModel;
use App\Validation\TrajetValidator;
use DateTimeImmutable;

/**
 * Tests des contrôles de cohérence d'un trajet.
 */
final class TrajetValidatorTest extends DatabaseTestCase
{
    private TrajetValidator $validator;
    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new TrajetValidator(new AgenceModel($this->pdo));
        $this->now = new DateTimeImmutable('2030-01-01 12:00:00');
    }

    /**
     * @param array<string, string> $override
     *
     * @return array<string, string>
     */
    private function input(array $override = []): array
    {
        return $override + [
            'agence_depart_id' => '1',
            'agence_arrivee_id' => '2',
            'date_depart' => '2030-01-02T08:00',
            'date_arrivee' => '2030-01-02T10:30',
            'places_total' => '4',
            'places_dispo' => '3',
        ];
    }

    public function testValidInputProducesNormalizedData(): void
    {
        $result = $this->validator->validate($this->input(), $this->now, true);

        $this->assertSame([], $result['errors']);
        $this->assertSame([
            'agence_depart_id' => 1,
            'agence_arrivee_id' => 2,
            'date_depart' => '2030-01-02 08:00:00',
            'date_arrivee' => '2030-01-02 10:30:00',
            'places_total' => 4,
            'places_dispo' => 3,
        ], $result['data']);
    }

    public function testSameDepartureAndArrivalAgencyIsRejected(): void
    {
        $result = $this->validator->validate($this->input(['agence_arrivee_id' => '1']), $this->now, true);

        $this->assertNull($result['data']);
        $this->assertArrayHasKey('agence_arrivee_id', $result['errors']);
    }

    public function testUnknownAgencyIsRejected(): void
    {
        $result = $this->validator->validate($this->input(['agence_depart_id' => '999']), $this->now, true);

        $this->assertArrayHasKey('agence_depart_id', $result['errors']);
    }

    public function testArrivalMustBeAfterDeparture(): void
    {
        $same = $this->validator->validate($this->input(['date_arrivee' => '2030-01-02T08:00']), $this->now, true);
        $before = $this->validator->validate($this->input(['date_arrivee' => '2030-01-02T07:00']), $this->now, true);

        $this->assertArrayHasKey('date_arrivee', $same['errors']);
        $this->assertArrayHasKey('date_arrivee', $before['errors']);
    }

    public function testDepartureInThePastIsRejectedOnlyWhenRequired(): void
    {
        $past = $this->input(['date_depart' => '2029-12-31T08:00', 'date_arrivee' => '2029-12-31T10:00']);

        $this->assertArrayHasKey('date_depart', $this->validator->validate($past, $this->now, true)['errors']);
        $this->assertSame([], $this->validator->validate($past, $this->now, false)['errors']);
    }

    public function testInvalidDatesAreRejected(): void
    {
        foreach (['', 'demain', '2030-02-31T08:00', '2030-13-01T08:00'] as $bad) {
            $result = $this->validator->validate($this->input(['date_depart' => $bad]), $this->now, false);
            $this->assertArrayHasKey('date_depart', $result['errors'], "Date « $bad » acceptée à tort");
        }
    }

    public function testSeatsAreChecked(): void
    {
        $this->assertArrayHasKey('places_total', $this->validator->validate($this->input(['places_total' => '0']), $this->now, true)['errors']);
        $this->assertArrayHasKey('places_total', $this->validator->validate($this->input(['places_total' => '10']), $this->now, true)['errors']);
        $this->assertArrayHasKey('places_total', $this->validator->validate($this->input(['places_total' => 'abc']), $this->now, true)['errors']);
        $this->assertArrayHasKey('places_dispo', $this->validator->validate($this->input(['places_dispo' => '5']), $this->now, true)['errors']);
        $this->assertArrayHasKey('places_dispo', $this->validator->validate($this->input(['places_dispo' => '-1']), $this->now, true)['errors']);
        $this->assertArrayHasKey('places_dispo', $this->validator->validate($this->input(['places_dispo' => '']), $this->now, true)['errors']);
        $this->assertSame([], $this->validator->validate($this->input(['places_dispo' => '0']), $this->now, true)['errors']);
    }
}
