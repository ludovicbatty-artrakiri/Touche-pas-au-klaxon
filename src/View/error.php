<?php
/**
 * Page d'erreur générique (404, 500…).
 *
 * @var string $title
 * @var string $message
 */

use App\Core\View;
?>
<h1 class="h3 mb-3"><?= View::e($title) ?></h1>
<p><?= View::e($message) ?></p>
<a class="btn btn-primary" href="<?= View::e(View::url('/')) ?>">Retour à l'accueil</a>
