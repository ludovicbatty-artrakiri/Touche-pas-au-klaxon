<?php
/**
 * Formulaire de connexion.
 *
 * @var string $email Dernier email saisi (pré-remplissage après erreur).
 */

use App\Core\Csrf;
use App\Core\View;
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <h1 class="h3 mb-4">Connexion</h1>

        <form method="post" action="<?= View::e(View::url('/connexion')) ?>" novalidate>
            <input type="hidden" name="_token" value="<?= View::e(Csrf::token()) ?>">

            <div class="mb-3">
                <label for="email" class="form-label">Adresse email</label>
                <input type="email" class="form-control" id="email" name="email"
                       value="<?= View::e($email) ?>" autocomplete="username" required autofocus>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Mot de passe</label>
                <input type="password" class="form-control" id="password" name="password"
                       autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-dark">Se connecter</button>
        </form>
    </div>
</div>
