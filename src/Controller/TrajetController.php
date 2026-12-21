<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Model\AgenceModel;
use App\Model\TrajetModel;
use App\Validation\TrajetValidator;
use DateTimeImmutable;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Page d'accueil (liste des trajets) et gestion des trajets par leurs auteurs.
 *
 * @phpstan-import-type TrajetRow from TrajetModel
 */
final class TrajetController extends Controller
{
    private TrajetModel $trajets;
    private AgenceModel $agences;
    private TrajetValidator $validator;

    /**
     * @param TrajetModel|null $trajets Modèle trajets (injectable pour les tests).
     * @param AgenceModel|null $agences Modèle agences (injectable pour les tests).
     */
    public function __construct(?TrajetModel $trajets = null, ?AgenceModel $agences = null)
    {
        $pdo = Database::getConnection();
        $this->trajets = $trajets ?? new TrajetModel($pdo);
        $this->agences = $agences ?? new AgenceModel($pdo);
        $this->validator = new TrajetValidator($this->agences);
    }

    /**
     * Page d'accueil : trajets à venir avec des places disponibles.
     *
     * Visiteur : informations de base. Utilisateur connecté : boutons de détail,
     * et de modification / suppression pour ses propres trajets.
     */
    public function index(): Response
    {
        return $this->render('trajet/index', [
            'title' => 'Trajets proposés',
            'trajets' => $this->trajets->findAvailable(new DateTimeImmutable()),
        ]);
    }

    /**
     * Formulaire de création d'un trajet.
     */
    public function create(): Response
    {
        if (($guard = $this->requireLogin()) !== null) {
            return $guard;
        }

        return $this->renderForm('Créer un trajet', '/trajets', [
            'agence_depart_id' => '',
            'agence_arrivee_id' => '',
            'date_depart' => '',
            'date_arrivee' => '',
            'places_total' => '',
            'places_dispo' => '',
        ], []);
    }

    /**
     * Enregistre un nouveau trajet (l'auteur est l'utilisateur connecté).
     *
     * @param Request $request Requête HTTP.
     */
    public function store(Request $request): Response
    {
        if (($guard = $this->requireLogin()) !== null) {
            return $guard;
        }
        if (($invalid = $this->checkCsrf($request)) !== null) {
            return $invalid;
        }

        $input = $this->readInput($request);
        $result = $this->validator->validate($input, new DateTimeImmutable(), true);
        $authorId = Auth::id();

        if ($result['data'] === null || $authorId === null) {
            return $this->renderForm('Créer un trajet', '/trajets', $input, $result['errors'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->trajets->create($result['data'], $authorId);

        return $this->redirect('/', 'Le trajet a été créé');
    }

    /**
     * Formulaire de modification d'un trajet (réservé à son auteur).
     *
     * @param string $id Identifiant du trajet (paramètre d'URL).
     */
    public function edit(string $id): Response
    {
        if (($guard = $this->requireLogin()) !== null) {
            return $guard;
        }

        $trajet = $this->findOwned((int) $id);
        if ($trajet instanceof Response) {
            return $trajet;
        }

        return $this->renderForm('Modifier un trajet', '/trajets/' . $trajet['id'] . '/modifier', [
            'agence_depart_id' => (string) $trajet['agence_depart_id'],
            'agence_arrivee_id' => (string) $trajet['agence_arrivee_id'],
            'date_depart' => (new DateTimeImmutable($trajet['date_depart']))->format('Y-m-d\TH:i'),
            'date_arrivee' => (new DateTimeImmutable($trajet['date_arrivee']))->format('Y-m-d\TH:i'),
            'places_total' => (string) $trajet['places_total'],
            'places_dispo' => (string) $trajet['places_dispo'],
        ], []);
    }

    /**
     * Enregistre la modification d'un trajet (réservé à son auteur).
     *
     * @param Request $request Requête HTTP.
     * @param string  $id      Identifiant du trajet (paramètre d'URL).
     */
    public function update(Request $request, string $id): Response
    {
        if (($guard = $this->requireLogin()) !== null) {
            return $guard;
        }
        if (($invalid = $this->checkCsrf($request)) !== null) {
            return $invalid;
        }

        $trajet = $this->findOwned((int) $id);
        if ($trajet instanceof Response) {
            return $trajet;
        }

        $input = $this->readInput($request);
        $result = $this->validator->validate($input, new DateTimeImmutable(), false);

        if ($result['data'] === null) {
            return $this->renderForm(
                'Modifier un trajet',
                '/trajets/' . $trajet['id'] . '/modifier',
                $input,
                $result['errors'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $this->trajets->update($trajet['id'], $result['data']);

        return $this->redirect('/', 'Le trajet a été modifié');
    }

    /**
     * Supprime un trajet (réservé à son auteur).
     *
     * @param Request $request Requête HTTP.
     * @param string  $id      Identifiant du trajet (paramètre d'URL).
     */
    public function delete(Request $request, string $id): Response
    {
        if (($guard = $this->requireLogin()) !== null) {
            return $guard;
        }
        if (($invalid = $this->checkCsrf($request)) !== null) {
            return $invalid;
        }

        $trajet = $this->findOwned((int) $id);
        if ($trajet instanceof Response) {
            return $trajet;
        }

        $this->trajets->delete($trajet['id']);

        return $this->redirect('/', 'Le trajet a été supprimé');
    }

    /**
     * Retourne le trajet s'il existe ET appartient à l'utilisateur connecté,
     * sinon une redirection avec message d'erreur.
     *
     * @param int $id Identifiant du trajet.
     *
     * @return TrajetRow|Response
     */
    private function findOwned(int $id): array|Response
    {
        $trajet = $this->trajets->find($id);
        if ($trajet === null) {
            return $this->redirect('/', "Ce trajet n'existe pas.", Session::ERROR);
        }
        if ($trajet['auteur_id'] !== Auth::id()) {
            return $this->redirect('/', 'Vous ne pouvez modifier que vos propres trajets.', Session::ERROR);
        }

        return $trajet;
    }

    /**
     * Récupère les champs du formulaire de trajet.
     *
     * @param Request $request Requête HTTP.
     *
     * @return array<string, string>
     */
    private function readInput(Request $request): array
    {
        $input = [];
        foreach (['agence_depart_id', 'agence_arrivee_id', 'date_depart', 'date_arrivee', 'places_total', 'places_dispo'] as $field) {
            $input[$field] = $this->input($request, $field);
        }

        return $input;
    }

    /**
     * Rend le formulaire de création / modification.
     *
     * @param string                $title  Titre de la page.
     * @param string                $action URL de soumission (chemin interne).
     * @param array<string, string> $values Valeurs à afficher dans les champs.
     * @param array<string, string> $errors Messages d'erreur par champ.
     * @param int                   $status Code HTTP.
     */
    private function renderForm(string $title, string $action, array $values, array $errors, int $status = Response::HTTP_OK): Response
    {
        return $this->render('trajet/form', [
            'title' => $title,
            'action' => $action,
            'values' => $values,
            'errors' => $errors,
            'agences' => $this->agences->findAll(),
            'maxPlaces' => TrajetValidator::MAX_PLACES,
        ], $status);
    }
}
