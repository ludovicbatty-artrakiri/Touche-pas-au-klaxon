<?php
/**
 * Layout général : header, messages flash, contenu, footer.
 *
 * @var string                                            $content   HTML de la page.
 * @var string                                            $title     Titre de la page.
 * @var list<array{type: string, message: string}>        $flashes   Messages flash.
 * @var array{id:int,nom:string,prenom:string,email:string,telephone:string,role:string}|null $authUser
 */

use App\Core\View;

$appName = \App\Core\Env::get('APP_NAME', 'Touche pas au klaxon');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= View::e($title) ?> - <?= View::e($appName) ?></title>
    <link rel="stylesheet" href="<?= View::e(View::asset('css/main.css')) ?>">
</head>
<body>
<div class="container py-3">
    <?php require __DIR__ . '/partials/header.php'; ?>
</div>

<main class="container pt-2 pb-4">
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= View::e($flash['type']) ?>" role="alert">
            <?= View::e($flash['message']) ?>
        </div>
    <?php endforeach; ?>

    <?= $content ?>
</main>

<footer class="app-footer text-center py-4">
    <small>&copy; <?= date('Y') ?> - <?= View::e($appName) ?> - CENEF - MVC PHP</small>
</footer>

<script src="<?= View::e(View::asset('js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= View::e(View::asset('js/app.js')) ?>"></script>
</body>
</html>
