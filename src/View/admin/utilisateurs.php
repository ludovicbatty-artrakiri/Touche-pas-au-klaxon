<?php
/**
 * Administration : liste des utilisateurs (lecture seule, données issues du SI RH).
 *
 * @var list<array{id:int,nom:string,prenom:string,telephone:string,email:string,role:string}> $utilisateurs
 */

use App\Core\View;
?>
<h1 class="h3 mb-3">Utilisateurs</h1>

<div class="table-responsive">
<table class="table table-striped table-app">
    <thead class="table-dark">
    <tr>
        <th scope="col">Nom</th>
        <th scope="col">Prénom</th>
        <th scope="col">Téléphone</th>
        <th scope="col">Email</th>
        <th scope="col">Rôle</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($utilisateurs as $u): ?>
        <tr>
            <td><?= View::e($u['nom']) ?></td>
            <td><?= View::e($u['prenom']) ?></td>
            <td><?= View::e($u['telephone']) ?></td>
            <td><?= View::e($u['email']) ?></td>
            <td><?= $u['role'] === 'ADMIN' ? 'Administrateur' : 'Utilisateur' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
