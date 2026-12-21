<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Model\AgenceModel;
use App\Model\TrajetModel;
use App\Model\UtilisateurModel;
use App\Validation\AgenceValidator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tableau de bord administrateur : utilisateurs, agences et trajets.
 *
 * Toutes les actions exigent le rôle administrateur.
 */
final class AdminController extends Controller
{
    private UtilisateurModel $users;
    private AgenceModel $agences;
    private TrajetModel $trajets;
    private AgenceValidator $agenceValidator;

    /**
     * Les modèles sont créés à partir de la connexion partagée.
     */
    public function __construct()
    {
        $pdo = Database::getConnection();
        $this->users = new UtilisateurModel($pdo);
        $this->agences = new AgenceModel($pdo);
        $this->trajets = new TrajetModel($pdo);
        $this->agenceValidator = new AgenceValidator($this->agences);
    }

    /**
     * Tableau de bord : compteurs et accès aux fonctionnalités.
     */
    public function dashboard(): Response
    {
        if (($guard = $this->requireAdmin()) !== null) {
            return $guard;
        }

        return $this->render('admin/dashboard', [
            'title' => 'Tableau de bord',
            'nbUtilisateurs' => $this->users->count(),
            'nbAgences' => $this->agences->count(),
            'nbTrajets' => $this->trajets->count(),
        ]);
    }

    /**
     * Liste des utilisateurs.
     */
    public function users(): Response
    {
        if (($guard = $this->requireAdmin()) !== null) {
            return $guard;
        }

        return $this->render('admin/utilisateurs', [
            'title' => 'Utilisateurs',
            'utilisateurs' => $this->users->findAll(),
        ]);
    }

    /**
     * Liste des agences.
     */
    public function agences(): Response
    {
        if (($guard = $this->requireAdmin()) !== null) {
            return $guard;
        }

        return $this->render('admin/agences', [
            'title' => 'Agences',
            'agences' => $this->agences->findAll(),
        ]);
    }

    /**
     * Formulaire de création d'une agence.
     */
    public function createAgence(): Response
    {
        if (($guard = $this->requireAdmin()) !== null) {
            return $guard;
        }

        return $this->renderAgenceForm('Créer une agence', '/admin/agences', '', null);
    }

    /**
     * Enregistre une nouvelle agence.
     *
     * @param Request $request Requête HTTP.
     */
    public function storeAgence(Request $request): Response
    {
        if (($guard = $this->requireAdmin()) !== null) {
            return $guard;
        }
        if (($invalid = $this->checkCsrf($request)) !== null) {
            return $invalid;
        }

        $nom = $this->input($request, 'nom');
        $error = $this->agenceValidator->validate($nom);
        if ($error !== null) {
            return $this->renderAgenceForm('Créer une agence', '/admin/agences', $nom, $error, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->agences->create($nom);

        return $this->redirect('/admin/agences', "L'agence a été créée");
    }

    /**
     * Formulaire de modification d'une agence.
     *
     * @param string $id Identifiant de l'agence (paramètre d'URL).
     */
    public function editAgence(string $id): Response
    {
        if (($guard = $this->requireAdmin()) !== null) {
            return $guard;
        }

        $agence = $this->agences->find((int) $id);
        if ($agence === null) {
            return $this->redirect('/admin/agences', "Cette agence n'existe pas.", Session::ERROR);
        }

        return $this->renderAgenceForm('Modifier une agence', '/admin/agences/' . $agence['id'] . '/modifier', $agence['nom'], null);
    }

    /**
     * Enregistre la modification d'une agence.
     *
     * @param Request $request Requête HTTP.
     * @param string  $id      Identifiant de l'agence (paramètre d'URL).
     */
    public function updateAgence(Request $request, string $id): Response
    {
        if (($guard = $this->requireAdmin()) !== null) {
            return $guard;
        }
        if (($invalid = $this->checkCsrf($request)) !== null) {
            return $invalid;
        }

        $agence = $this->agences->find((int) $id);
        if ($agence === null) {
            return $this->redirect('/admin/agences', "Cette agence n'existe pas.", Session::ERROR);
        }

        $nom = $this->input($request, 'nom');
        $error = $this->agenceValidator->validate($nom, $agence['id']);
        if ($error !== null) {
            return $this->renderAgenceForm(
                'Modifier une agence',
                '/admin/agences/' . $agence['id'] . '/modifier',
                $nom,
                $error,
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $this->agences->update($agence['id'], $nom);

        return $this->redirect('/admin/agences', "L'agence a été modifiée");
    }

    /**
     * Supprime une agence, sauf si des trajets l'utilisent.
     *
     * @param Request $request Requête HTTP.
     * @param string  $id      Identifiant de l'agence (paramètre d'URL).
     */
    public function deleteAgence(Request $request, string $id): Response
    {
        if (($guard = $this->requireAdmin()) !== null) {
            return $guard;
        }
        if (($invalid = $this->checkCsrf($request)) !== null) {
            return $invalid;
        }

        $agence = $this->agences->find((int) $id);
        if ($agence === null) {
            return $this->redirect('/admin/agences', "Cette agence n'existe pas.", Session::ERROR);
        }
        if ($this->agences->countTrajets($agence['id']) > 0) {
            return $this->redirect(
                '/admin/agences',
                "Impossible de supprimer l'agence « {$agence['nom']} » : des trajets l'utilisent.",
                Session::ERROR
            );
        }

        $this->agences->delete($agence['id']);

        return $this->redirect('/admin/agences', "L'agence a été supprimée");
    }

    /**
     * Liste de tous les trajets.
     */
    public function trajets(): Response
    {
        if (($guard = $this->requireAdmin()) !== null) {
            return $guard;
        }

        return $this->render('admin/trajets', [
            'title' => 'Trajets',
            'trajets' => $this->trajets->findAll(),
        ]);
    }

    /**
     * Supprime un trajet (action d'administration).
     *
     * @param Request $request Requête HTTP.
     * @param string  $id      Identifiant du trajet (paramètre d'URL).
     */
    public function deleteTrajet(Request $request, string $id): Response
    {
        if (($guard = $this->requireAdmin()) !== null) {
            return $guard;
        }
        if (($invalid = $this->checkCsrf($request)) !== null) {
            return $invalid;
        }

        if (!$this->trajets->delete((int) $id)) {
            return $this->redirect('/admin/trajets', "Ce trajet n'existe pas.", Session::ERROR);
        }

        return $this->redirect('/admin/trajets', 'Le trajet a été supprimé');
    }

    /**
     * Rend le formulaire de création / modification d'une agence.
     *
     * @param string      $title  Titre de la page.
     * @param string      $action URL de soumission (chemin interne).
     * @param string      $nom    Valeur du champ.
     * @param string|null $error  Message d'erreur éventuel.
     * @param int         $status Code HTTP.
     */
    private function renderAgenceForm(string $title, string $action, string $nom, ?string $error, int $status = Response::HTTP_OK): Response
    {
        return $this->render('admin/agence_form', [
            'title' => $title,
            'action' => $action,
            'nom' => $nom,
            'error' => $error,
            'maxLength' => AgenceValidator::MAX_LENGTH,
        ], $status);
    }
}
