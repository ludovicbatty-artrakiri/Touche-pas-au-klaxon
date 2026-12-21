<?php
/**
 * Administration : formulaire de création / modification d'une agence.
 *
 * @var string      $title
 * @var string      $action    URL (chemin interne) de soumission.
 * @var string      $nom
 * @var string|null $error
 * @var int         $maxLength
 */

use App\Core\Csrf;
use App\Core\View;
?>
<h1 class="h3 mb-4"><?= View::e($title) ?></h1>

<form method="post" action="<?= View::e(View::url($action)) ?>" novalidate>
    <input type="hidden" name="_token" value="<?= View::e(Csrf::token()) ?>">

    <div class="mb-3">
        <label for="nom" class="form-label">Nom de l'agence (ville)</label>
        <input type="text" id="nom" name="nom" class="form-control<?= $error !== null ? ' is-invalid' : '' ?>"
               maxlength="<?= (int) $maxLength ?>" value="<?= View::e($nom) ?>" required autofocus>
        <?php if ($error !== null): ?><div class="invalid-feedback"><?= View::e($error) ?></div><?php endif; ?>
    </div>

    <button type="submit" class="btn btn-dark">Enregistrer</button>
    <a class="btn btn-outline-secondary" href="<?= View::e(View::url('/admin/agences')) ?>">Annuler</a>
</form>
