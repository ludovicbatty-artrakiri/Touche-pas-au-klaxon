<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminController;
use App\Core\Csrf;
use App\Core\Session;
use App\Model\AgenceModel;
use App\Model\TrajetModel;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests des actions d'écriture réservées à l'administrateur
 * (agences : CRUD ; trajets : suppression).
 */
final class AdminControllerTest extends DatabaseTestCase
{
    /**
     * @param array<string, string> $fields
     */
    private function post(array $fields = []): Request
    {
        return Request::create('/admin', 'POST', $fields + ['_token' => Csrf::token()]);
    }

    public function testStandardUserIsDeniedAdminActions(): void
    {
        $this->loginAs(1, 'USER');

        $response = (new AdminController())->storeAgence($this->post(['nom' => 'Dijon']));

        $this->assertSame(302, $response->getStatusCode());
        $this->assertNull((new AgenceModel($this->pdo))->findByName('Dijon'));
        $this->assertSame('danger', Session::pullFlashes()[0]['type']);
    }

    public function testAdminCreatesAgencyThenRedirectsWithFlash(): void
    {
        $this->loginAs(3, 'ADMIN');

        $response = (new AdminController())->storeAgence($this->post(['nom' => 'Dijon']));

        $this->assertSame('/admin/agences', (string) $response->headers->get('Location'));
        $this->assertSame([['type' => 'success', 'message' => "L'agence a été créée"]], Session::pullFlashes());
        $this->assertNotNull((new AgenceModel($this->pdo))->findByName('Dijon'));
    }

    public function testAdminCannotCreateDuplicateOrEmptyAgency(): void
    {
        $this->loginAs(3, 'ADMIN');
        $controller = new AdminController();

        $duplicate = $controller->storeAgence($this->post(['nom' => 'Paris']));
        $empty = $controller->storeAgence($this->post(['nom' => '  ']));

        $this->assertSame(422, $duplicate->getStatusCode());
        $this->assertSame(422, $empty->getStatusCode());
        $this->assertSame(3, (new AgenceModel($this->pdo))->count());
    }

    public function testAdminRenamesAgency(): void
    {
        $this->loginAs(3, 'ADMIN');

        $response = (new AdminController())->updateAgence($this->post(['nom' => 'Paris Nord']), '1');

        $this->assertSame('/admin/agences', (string) $response->headers->get('Location'));
        $this->assertSame([['type' => 'success', 'message' => "L'agence a été modifiée"]], Session::pullFlashes());
        $agence = (new AgenceModel($this->pdo))->find(1);
        $this->assertSame('Paris Nord', $agence['nom'] ?? null);
    }

    public function testAdminDeletesUnusedAgency(): void
    {
        $this->loginAs(3, 'ADMIN');

        $response = (new AdminController())->deleteAgence($this->post(), '3');

        $this->assertSame('/admin/agences', (string) $response->headers->get('Location'));
        $this->assertSame([['type' => 'success', 'message' => "L'agence a été supprimée"]], Session::pullFlashes());
        $this->assertNull((new AgenceModel($this->pdo))->find(3));
    }

    public function testAdminCannotDeleteAgencyUsedByATrip(): void
    {
        $this->insertTrajet(1, 2, '2030-01-10 08:00:00', '2030-01-10 10:00:00', 4, 3, 1);
        $this->loginAs(3, 'ADMIN');

        (new AdminController())->deleteAgence($this->post(), '1');

        $this->assertNotNull((new AgenceModel($this->pdo))->find(1));
        $flash = Session::pullFlashes()[0];
        $this->assertSame('danger', $flash['type']);
        $this->assertStringContainsString("des trajets l'utilisent", $flash['message']);
    }

    public function testAdminDeletesAnyTrip(): void
    {
        $id = $this->insertTrajet(1, 2, '2030-01-10 08:00:00', '2030-01-10 10:00:00', 4, 3, 1);
        $this->loginAs(3, 'ADMIN');

        $response = (new AdminController())->deleteTrajet($this->post(), (string) $id);

        $this->assertSame('/admin/trajets', (string) $response->headers->get('Location'));
        $this->assertSame([['type' => 'success', 'message' => 'Le trajet a été supprimé']], Session::pullFlashes());
        $this->assertNull((new TrajetModel($this->pdo))->find($id));
    }

    public function testDeleteWithBadCsrfTokenDoesNothing(): void
    {
        $id = $this->insertTrajet(1, 2, '2030-01-10 08:00:00', '2030-01-10 10:00:00', 4, 3, 1);
        $this->loginAs(3, 'ADMIN');

        (new AdminController())->deleteTrajet(Request::create('/admin', 'POST', ['_token' => 'faux']), (string) $id);

        $this->assertNotNull((new TrajetModel($this->pdo))->find($id));
    }
}
