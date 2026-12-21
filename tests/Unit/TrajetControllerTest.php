<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\TrajetController;
use App\Core\Csrf;
use App\Core\Session;
use App\Model\TrajetModel;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests des actions d'écriture du contrôleur de trajets : droits d'accès,
 * validation, redirection + message flash après succès (Post/Redirect/Get).
 */
final class TrajetControllerTest extends DatabaseTestCase
{
    /**
     * @param array<string, string> $override
     */
    private function post(array $override = []): Request
    {
        $fields = $override + [
            '_token' => Csrf::token(),
            'agence_depart_id' => '1',
            'agence_arrivee_id' => '2',
            'date_depart' => (new \DateTimeImmutable('+3 days 08:00'))->format('Y-m-d\TH:i'),
            'date_arrivee' => (new \DateTimeImmutable('+3 days 10:00'))->format('Y-m-d\TH:i'),
            'places_total' => '4',
            'places_dispo' => '3',
        ];

        return Request::create('/trajets', 'POST', $fields);
    }

    public function testVisitorCannotCreateATrip(): void
    {
        $response = (new TrajetController())->store($this->post());

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith('/connexion', (string) $response->headers->get('Location'));
        $this->assertSame(0, (new TrajetModel($this->pdo))->count());
    }

    public function testStoreCreatesTripForLoggedUserThenRedirectsWithFlash(): void
    {
        $this->loginAs(1);

        $response = (new TrajetController())->store($this->post());

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/', (string) $response->headers->get('Location'));
        $this->assertSame([['type' => 'success', 'message' => 'Le trajet a été créé']], Session::pullFlashes());

        $trajets = (new TrajetModel($this->pdo))->findAll();
        $this->assertCount(1, $trajets);
        $this->assertSame(1, $trajets[0]['auteur_id'], "L'auteur est l'utilisateur connecté");
    }

    public function testStoreRejectsInvalidDataWithoutWriting(): void
    {
        $this->loginAs(1);

        $response = (new TrajetController())->store($this->post(['agence_arrivee_id' => '1']));

        $this->assertSame(422, $response->getStatusCode());
        $this->assertStringContainsString('doit être différente', (string) $response->getContent());
        $this->assertSame(0, (new TrajetModel($this->pdo))->count());
    }

    public function testStoreRejectsMissingCsrfToken(): void
    {
        $this->loginAs(1);

        $response = (new TrajetController())->store($this->post(['_token' => 'faux']));

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(0, (new TrajetModel($this->pdo))->count());
    }

    public function testAuthorCanUpdateOwnTrip(): void
    {
        $id = $this->insertTrajet(1, 2, '2030-01-10 08:00:00', '2030-01-10 10:00:00', 4, 3, 1);
        $this->loginAs(1);

        $response = (new TrajetController())->update($this->post([
            'agence_arrivee_id' => '3',
            'date_depart' => '2030-01-10T09:00',
            'date_arrivee' => '2030-01-10T12:00',
            'places_dispo' => '1',
        ]), (string) $id);

        $this->assertSame('/', (string) $response->headers->get('Location'));
        $this->assertSame([['type' => 'success', 'message' => 'Le trajet a été modifié']], Session::pullFlashes());
        $trajet = (new TrajetModel($this->pdo))->find($id);
        $this->assertNotNull($trajet);
        $this->assertSame('Marseille', $trajet['arrivee']);
        $this->assertSame(1, $trajet['places_dispo']);
    }

    public function testUserCannotUpdateOrDeleteSomeoneElsesTrip(): void
    {
        $id = $this->insertTrajet(1, 2, '2030-01-10 08:00:00', '2030-01-10 10:00:00', 4, 3, 1);
        $this->loginAs(2);

        $update = (new TrajetController())->update($this->post(['places_dispo' => '0']), (string) $id);
        $delete = (new TrajetController())->delete($this->post(), (string) $id);

        $this->assertSame(302, $update->getStatusCode());
        $this->assertSame(302, $delete->getStatusCode());
        $trajet = (new TrajetModel($this->pdo))->find($id);
        $this->assertNotNull($trajet, "Le trajet d'un autre ne doit pas être supprimé");
        $this->assertSame(3, $trajet['places_dispo'], "Le trajet d'un autre ne doit pas être modifié");
        $this->assertSame('danger', Session::pullFlashes()[0]['type']);
    }

    public function testAuthorCanDeleteOwnTripThenRedirectsWithFlash(): void
    {
        $id = $this->insertTrajet(1, 2, '2030-01-10 08:00:00', '2030-01-10 10:00:00', 4, 3, 1);
        $this->loginAs(1);

        $response = (new TrajetController())->delete($this->post(), (string) $id);

        $this->assertSame('/', (string) $response->headers->get('Location'));
        $this->assertSame([['type' => 'success', 'message' => 'Le trajet a été supprimé']], Session::pullFlashes());
        $this->assertNull((new TrajetModel($this->pdo))->find($id));
    }

    public function testHomePageListsOnlyAvailableFutureTrips(): void
    {
        $this->insertTrajet(1, 2, '2099-01-10 08:00:00', '2099-01-10 10:00:00', 4, 3, 1);
        $this->insertTrajet(2, 3, '2099-01-11 08:00:00', '2099-01-11 10:00:00', 4, 0, 1);   // complet
        $this->insertTrajet(1, 3, '2001-01-11 08:00:00', '2001-01-11 10:00:00', 4, 2, 1);   // passé

        $html = (string) (new TrajetController())->index()->getContent();

        $this->assertStringContainsString('10/01/99', $html);
        $this->assertStringNotContainsString('11/01/99', $html);
        $this->assertStringNotContainsString('11/01/01', $html);
        $this->assertStringContainsString('veuillez vous connecter', $html);
    }
}
