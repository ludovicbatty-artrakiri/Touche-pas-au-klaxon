<?php
/**
 * Administration : liste de tous les trajets, avec suppression.
 *
 * @var list<array{id:int,depart:string,arrivee:string,date_depart:string,date_arrivee:string,places_total:int,places_dispo:int,auteur_nom:string,auteur_prenom:string}> $trajets
 */

use App\Core\Csrf;
use App\Core\Icon;
use App\Core\View;
?>
<h1 class="h3 mb-3">Trajets</h1>

<div class="table-responsive">
<table class="table table-striped table-app">
    <thead class="table-dark">
    <tr>
        <th scope="col">Départ</th>
        <th scope="col">Date</th>
        <th scope="col">Heure</th>
        <th scope="col">Destination</th>
        <th scope="col">Date</th>
        <th scope="col">Heure</th>
        <th scope="col">Places dispo</th>
        <th scope="col">Places total</th>
        <th scope="col">Auteur</th>
        <th scope="col"><span class="visually-hidden">Actions</span></th>
    </tr>
    </thead>
    <tbody>
    <?php if ($trajets === []): ?>
        <tr><td colspan="10" class="text-muted py-4">Aucun trajet.</td></tr>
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
            <td><?= View::e($t['places_total']) ?></td>
            <td><?= View::e($t['auteur_prenom'] . ' ' . $t['auteur_nom']) ?></td>
            <td class="col-actions">
                <form method="post" class="d-inline" data-confirm="Supprimer ce trajet ?"
                      action="<?= View::e(View::url('/admin/trajets/' . $t['id'] . '/supprimer')) ?>">
                    <input type="hidden" name="_token" value="<?= View::e(Csrf::token()) ?>">
                    <button type="submit" class="btn btn-icon btn-icon-danger" title="Supprimer le trajet">
                        <?= Icon::render('trash', 'Supprimer') ?>
                    </button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
