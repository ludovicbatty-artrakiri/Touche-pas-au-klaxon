<?php
/**
 * En-tête : trois variantes selon le profil (visiteur, utilisateur, administrateur).
 *
 * @var array{id:int,nom:string,prenom:string,email:string,telephone:string,role:string}|null $authUser
 */

use App\Core\Csrf;
use App\Core\View;

$appName = \App\Core\Env::get('APP_NAME', 'Touche pas au klaxon');
$isAdmin = $authUser !== null && $authUser['role'] === 'ADMIN';
$brandUrl = $isAdmin ? View::url('/admin') : View::url('/');
?>
<nav class="navbar navbar-expand app-header px-3">
    <a class="navbar-brand" href="<?= View::e($brandUrl) ?>"><?= View::e($appName) ?></a>

    <div class="ms-auto d-flex align-items-center gap-2">
        <?php if ($authUser === null): ?>
            <a class="btn btn-dark btn-sm" href="<?= View::e(View::url('/connexion')) ?>">Connexion</a>
        <?php else: ?>
            <?php if ($isAdmin): ?>
                <a class="btn btn-secondary btn-sm" href="<?= View::e(View::url('/admin/utilisateurs')) ?>">Utilisateurs</a>
                <a class="btn btn-secondary btn-sm" href="<?= View::e(View::url('/admin/agences')) ?>">Agences</a>
                <a class="btn btn-secondary btn-sm" href="<?= View::e(View::url('/admin/trajets')) ?>">Trajets</a>
            <?php else: ?>
                <a class="btn btn-dark btn-sm" href="<?= View::e(View::url('/trajets/creer')) ?>">Créer un trajet</a>
            <?php endif; ?>
            <span class="navbar-text px-2">Bonjour <?= View::e($authUser['prenom']) ?> <?= View::e($authUser['nom']) ?></span>
            <form method="post" action="<?= View::e(View::url('/deconnexion')) ?>" class="m-0">
                <input type="hidden" name="_token" value="<?= View::e(Csrf::token()) ?>">
                <button type="submit" class="btn btn-dark btn-sm">Déconnexion</button>
            </form>
        <?php endif; ?>
    </div>
</nav>
