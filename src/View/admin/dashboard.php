<?php
/**
 * Tableau de bord de l'administrateur.
 *
 * @var int $nbUtilisateurs
 * @var int $nbAgences
 * @var int $nbTrajets
 */

use App\Core\View;

$cards = [
    ['Utilisateurs', $nbUtilisateurs, '/admin/utilisateurs', 'Consulter la liste des employés.'],
    ['Agences', $nbAgences, '/admin/agences', 'Créer, modifier ou supprimer une agence.'],
    ['Trajets', $nbTrajets, '/admin/trajets', 'Consulter et supprimer les trajets.'],
];
?>
<h1 class="h3 mb-4">Tableau de bord</h1>

<div class="row g-3">
    <?php foreach ($cards as [$label, $count, $path, $help]): ?>
        <div class="col-md-4">
            <div class="card card-dashboard h-100">
                <div class="card-header"><?= View::e($label) ?></div>
                <div class="card-body">
                    <p class="display-6 mb-1"><?= View::e($count) ?></p>
                    <p class="card-text"><?= View::e($help) ?></p>
                    <a class="btn btn-secondary btn-sm" href="<?= View::e(View::url($path)) ?>">Accéder</a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
