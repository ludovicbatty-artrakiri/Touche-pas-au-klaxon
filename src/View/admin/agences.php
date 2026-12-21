<?php
/**
 * Administration : liste des agences avec création / modification / suppression.
 *
 * @var list<array{id:int, nom:string}> $agences
 */

use App\Core\Csrf;
use App\Core\Icon;
use App\Core\View;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Agences</h1>
    <a class="btn btn-dark" href="<?= View::e(View::url('/admin/agences/creer')) ?>">Créer une agence</a>
</div>

<div class="table-responsive">
<table class="table table-striped table-app">
    <thead class="table-dark">
    <tr>
        <th scope="col">Ville</th>
        <th scope="col"><span class="visually-hidden">Actions</span></th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($agences as $a): ?>
        <tr>
            <td><?= View::e($a['nom']) ?></td>
            <td class="col-actions">
                <a class="btn btn-icon" title="Modifier l'agence"
                   href="<?= View::e(View::url('/admin/agences/' . $a['id'] . '/modifier')) ?>">
                    <?= Icon::render('edit', 'Modifier') ?>
                </a>
                <form method="post" class="d-inline" data-confirm="Supprimer cette agence ?"
                      action="<?= View::e(View::url('/admin/agences/' . $a['id'] . '/supprimer')) ?>">
                    <input type="hidden" name="_token" value="<?= View::e(Csrf::token()) ?>">
                    <button type="submit" class="btn btn-icon btn-icon-danger" title="Supprimer l'agence">
                        <?= Icon::render('trash', 'Supprimer') ?>
                    </button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
