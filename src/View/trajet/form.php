<?php
/**
 * Formulaire de création / modification d'un trajet.
 *
 * @var string                                  $title
 * @var string                                  $action   URL (chemin interne) de soumission.
 * @var array<string, string>                   $values   Valeurs des champs.
 * @var array<string, string>                   $errors   Erreurs par champ.
 * @var list<array{id:int, nom:string}>         $agences
 * @var int                                     $maxPlaces
 * @var array{id:int,nom:string,prenom:string,email:string,telephone:string,role:string}|null $authUser
 */

use App\Core\Csrf;
use App\Core\View;

/** Classe CSS de validation d'un champ. */
$invalid = static fn (string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
?>
<h1 class="h3 mb-4"><?= View::e($title) ?></h1>

<form method="post" action="<?= View::e(View::url($action)) ?>" novalidate>
    <input type="hidden" name="_token" value="<?= View::e(Csrf::token()) ?>">

    <!-- Coordonnées de l'auteur : pré-renseignées, non modifiables -->
    <fieldset class="mb-4">
        <legend class="h6">Personne à contacter</legend>
        <div class="row g-3">
            <div class="col-md-2">
                <label for="nom" class="form-label">Nom</label>
                <input type="text" id="nom" class="form-control" value="<?= View::e($authUser['nom'] ?? '') ?>" readonly disabled>
            </div>
            <div class="col-md-2">
                <label for="prenom" class="form-label">Prénom</label>
                <input type="text" id="prenom" class="form-control" value="<?= View::e($authUser['prenom'] ?? '') ?>" readonly disabled>
            </div>
            <div class="col-md-5">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" class="form-control" value="<?= View::e($authUser['email'] ?? '') ?>" readonly disabled>
            </div>
            <div class="col-md-3">
                <label for="telephone" class="form-label">Téléphone</label>
                <input type="text" id="telephone" class="form-control" value="<?= View::e($authUser['telephone'] ?? '') ?>" readonly disabled>
            </div>
        </div>
    </fieldset>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="agence_depart_id" class="form-label">Agence de départ</label>
            <select id="agence_depart_id" name="agence_depart_id" class="form-select<?= $invalid('agence_depart_id') ?>" required>
                <option value="">Choisir…</option>
                <?php foreach ($agences as $agence): ?>
                    <option value="<?= $agence['id'] ?>" <?= ($values['agence_depart_id'] ?? '') === (string) $agence['id'] ? 'selected' : '' ?>>
                        <?= View::e($agence['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['agence_depart_id'])): ?><div class="invalid-feedback"><?= View::e($errors['agence_depart_id']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label for="agence_arrivee_id" class="form-label">Agence d'arrivée</label>
            <select id="agence_arrivee_id" name="agence_arrivee_id" class="form-select<?= $invalid('agence_arrivee_id') ?>" required>
                <option value="">Choisir…</option>
                <?php foreach ($agences as $agence): ?>
                    <option value="<?= $agence['id'] ?>" <?= ($values['agence_arrivee_id'] ?? '') === (string) $agence['id'] ? 'selected' : '' ?>>
                        <?= View::e($agence['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['agence_arrivee_id'])): ?><div class="invalid-feedback"><?= View::e($errors['agence_arrivee_id']) ?></div><?php endif; ?>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label for="date_depart" class="form-label">Date et heure de départ</label>
            <input type="datetime-local" id="date_depart" name="date_depart" class="form-control<?= $invalid('date_depart') ?>"
                   value="<?= View::e($values['date_depart'] ?? '') ?>" required>
            <?php if (isset($errors['date_depart'])): ?><div class="invalid-feedback"><?= View::e($errors['date_depart']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label for="date_arrivee" class="form-label">Date et heure d'arrivée</label>
            <input type="datetime-local" id="date_arrivee" name="date_arrivee" class="form-control<?= $invalid('date_arrivee') ?>"
                   value="<?= View::e($values['date_arrivee'] ?? '') ?>" required>
            <?php if (isset($errors['date_arrivee'])): ?><div class="invalid-feedback"><?= View::e($errors['date_arrivee']) ?></div><?php endif; ?>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <label for="places_total" class="form-label">Nombre total de places</label>
            <input type="number" id="places_total" name="places_total" class="form-control<?= $invalid('places_total') ?>"
                   min="1" max="<?= (int) $maxPlaces ?>" value="<?= View::e($values['places_total'] ?? '') ?>" required>
            <?php if (isset($errors['places_total'])): ?><div class="invalid-feedback"><?= View::e($errors['places_total']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
            <label for="places_dispo" class="form-label">Places disponibles</label>
            <input type="number" id="places_dispo" name="places_dispo" class="form-control<?= $invalid('places_dispo') ?>"
                   min="0" max="<?= (int) $maxPlaces ?>" value="<?= View::e($values['places_dispo'] ?? '') ?>" required>
            <?php if (isset($errors['places_dispo'])): ?><div class="invalid-feedback"><?= View::e($errors['places_dispo']) ?></div><?php endif; ?>
        </div>
    </div>

    <button type="submit" class="btn btn-dark">Enregistrer</button>
    <a class="btn btn-outline-secondary" href="<?= View::e(View::url('/')) ?>">Annuler</a>
</form>
