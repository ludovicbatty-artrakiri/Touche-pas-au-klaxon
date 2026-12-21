<?php
/**
 * Page d'accueil : liste des trajets proposés.
 *
 * @var list<array<string, mixed>> $trajets
 * @var array{id:int,nom:string,prenom:string,email:string,telephone:string,role:string}|null $authUser
 *
 * @phpstan-var list<array{id:int,depart:string,arrivee:string,date_depart:string,date_arrivee:string,places_total:int,places_dispo:int,auteur_id:int,auteur_nom:string,auteur_prenom:string,auteur_telephone:string,auteur_email:string}> $trajets
 */

use App\Core\Csrf;
use App\Core\Icon;
use App\Core\View;

$connected = $authUser !== null;
?>
<h1 class="h3 mb-3">
    <?= $connected ? 'Trajets proposés' : "Pour obtenir plus d'informations sur un trajet, veuillez vous connecter" ?>
</h1>

<div class="table-responsive">
<table class="table table-striped table-app align-middle">
    <thead class="table-dark">
    <tr>
        <th scope="col">Départ</th>
        <th scope="col">Date</th>
        <th scope="col">Heure</th>
        <th scope="col">Destination</th>
        <th scope="col">Date</th>
        <th scope="col">Heure</th>
        <th scope="col">Places</th>
        <?php if ($connected): ?><th scope="col"><span class="visually-hidden">Actions</span></th><?php endif; ?>
    </tr>
    </thead>
    <tbody>
    <?php if ($trajets === []): ?>
        <tr><td colspan="<?= $connected ? 8 : 7 ?>" class="text-muted py-4">Aucun trajet disponible pour le moment.</td></tr>
    <?php endif; ?>
    <?php foreach ($trajets as $t): ?>
        <tr>
            <td><?= View::e($t['depart']) ?></td>
            <td><?= View::e(View::date($t['date_depart'])) ?></td>
            <td><?= View::e(View::time($t['date_depart'])) ?></td>
            <td><?= View::e($t['arrivee']) ?></td>
            <td><?= View::e(View::date($t['date_arrivee'])) ?></td>
            <td><?= View::e(View::time($t['date_arrivee'])) ?></td>
            <td><?= View::e($t['places_dispo']) ?></td>
            <?php if ($authUser !== null): ?>
                <td class="col-actions">
                    <button type="button" class="btn btn-icon" title="Détails du trajet"
                            data-bs-toggle="modal" data-bs-target="#trajetModal"
                            data-auteur="<?= View::e($t['auteur_prenom'] . ' ' . $t['auteur_nom']) ?>"
                            data-telephone="<?= View::e($t['auteur_telephone']) ?>"
                            data-email="<?= View::e($t['auteur_email']) ?>"
                            data-places="<?= View::e($t['places_total']) ?>">
                        <?= Icon::render('eye', 'Voir les détails') ?>
                    </button>
                    <?php if ($t['auteur_id'] === $authUser['id']): ?>
                        <a class="btn btn-icon" title="Modifier le trajet"
                           href="<?= View::e(View::url('/trajets/' . $t['id'] . '/modifier')) ?>">
                            <?= Icon::render('edit', 'Modifier') ?>
                        </a>
                        <form method="post" class="d-inline" data-confirm="Supprimer ce trajet ?"
                              action="<?= View::e(View::url('/trajets/' . $t['id'] . '/supprimer')) ?>">
                            <input type="hidden" name="_token" value="<?= View::e(Csrf::token()) ?>">
                            <button type="submit" class="btn btn-icon btn-icon-danger" title="Supprimer le trajet">
                                <?= Icon::render('trash', 'Supprimer') ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php if ($connected): ?>
    <!-- Fenêtre modale : les valeurs sont injectées par assets/js/app.js -->
    <div class="modal fade" id="trajetModal" tabindex="-1" aria-labelledby="trajetModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5 visually-hidden" id="trajetModalLabel">Détails du trajet</h2>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <p>Auteur : <strong data-field="auteur"></strong></p>
                    <p>Téléphone : <strong data-field="telephone"></strong></p>
                    <p>Email : <strong data-field="email"></strong></p>
                    <p class="mb-0">Nombre total de places : <span data-field="places"></span></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
