<?php

declare(strict_types=1);

namespace App\Validation;

use App\Model\AgenceModel;
use DateTimeImmutable;

/**
 * Contrôles de cohérence d'un trajet (création et modification).
 *
 * Règles :
 *  - agences de départ et d'arrivée existantes ;
 *  - agence de départ différente de l'agence d'arrivée ;
 *  - dates valides, et arrivée strictement après le départ ;
 *  - (création) départ dans le futur ;
 *  - nombre total de places entre 1 et {@see TrajetValidator::MAX_PLACES} ;
 *  - places disponibles entre 0 et le nombre total de places.
 *
 * @phpstan-import-type TrajetData from \App\Model\TrajetModel
 */
final class TrajetValidator
{
    /** Capacité maximale d'un véhicule (hors conducteur). */
    public const MAX_PLACES = 9;

    /** Formats de date acceptés (champ HTML `datetime-local`, puis format SQL). */
    private const FORMATS = ['Y-m-d\TH:i', 'Y-m-d H:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i:s'];

    /**
     * @param AgenceModel $agences Pour vérifier l'existence des agences.
     */
    public function __construct(private AgenceModel $agences)
    {
    }

    /**
     * Valide les données saisies.
     *
     * @param array<string, string> $input         Champs du formulaire (texte brut).
     * @param DateTimeImmutable     $now           Instant de référence.
     * @param bool                  $requireFuture Exiger un départ dans le futur (création).
     *
     * @return array{errors: array<string, string>, data: TrajetData|null}
     *         `data` n'est renseigné que si `errors` est vide.
     */
    public function validate(array $input, DateTimeImmutable $now, bool $requireFuture): array
    {
        $errors = [];

        $departId = $this->toInt($input['agence_depart_id'] ?? '');
        $arriveeId = $this->toInt($input['agence_arrivee_id'] ?? '');

        if ($departId === null || $this->agences->find($departId) === null) {
            $errors['agence_depart_id'] = "Veuillez choisir une agence de départ valide.";
        }
        if ($arriveeId === null || $this->agences->find($arriveeId) === null) {
            $errors['agence_arrivee_id'] = "Veuillez choisir une agence d'arrivée valide.";
        }
        if (!isset($errors['agence_depart_id']) && !isset($errors['agence_arrivee_id']) && $departId === $arriveeId) {
            $errors['agence_arrivee_id'] = "L'agence d'arrivée doit être différente de l'agence de départ.";
        }

        $depart = $this->toDate($input['date_depart'] ?? '');
        $arrivee = $this->toDate($input['date_arrivee'] ?? '');

        if ($depart === null) {
            $errors['date_depart'] = 'La date et l\'heure de départ sont invalides.';
        } elseif ($requireFuture && $depart <= $now) {
            $errors['date_depart'] = 'Le départ doit être prévu dans le futur.';
        }

        if ($arrivee === null) {
            $errors['date_arrivee'] = "La date et l'heure d'arrivée sont invalides.";
        } elseif ($depart !== null && $arrivee <= $depart) {
            $errors['date_arrivee'] = "L'arrivée doit avoir lieu après le départ.";
        }

        $total = $this->toInt($input['places_total'] ?? '');
        $dispo = $this->toInt($input['places_dispo'] ?? '');

        if ($total === null || $total < 1 || $total > self::MAX_PLACES) {
            $errors['places_total'] = sprintf('Le nombre total de places doit être compris entre 1 et %d.', self::MAX_PLACES);
        }
        if ($dispo === null || $dispo < 0) {
            $errors['places_dispo'] = 'Le nombre de places disponibles doit être un entier positif ou nul.';
        } elseif ($total !== null && $dispo > $total) {
            $errors['places_dispo'] = 'Les places disponibles ne peuvent pas dépasser le nombre total de places.';
        }

        if ($errors !== [] || $departId === null || $arriveeId === null
            || $depart === null || $arrivee === null || $total === null || $dispo === null) {
            return ['errors' => $errors, 'data' => null];
        }

        return [
            'errors' => [],
            'data' => [
                'agence_depart_id' => $departId,
                'agence_arrivee_id' => $arriveeId,
                'date_depart' => $depart->format(\App\Model\TrajetModel::DB_DATETIME),
                'date_arrivee' => $arrivee->format(\App\Model\TrajetModel::DB_DATETIME),
                'places_total' => $total,
                'places_dispo' => $dispo,
            ],
        ];
    }

    /**
     * Convertit une saisie en entier strict (refuse « 3abc », « 2.5 », vide…).
     *
     * @param string $value Saisie.
     */
    private function toInt(string $value): ?int
    {
        $value = trim($value);

        return preg_match('/^\d{1,9}$/', $value) === 1 ? (int) $value : null;
    }

    /**
     * Convertit une saisie en date, en refusant les dates inexistantes (ex. 31/02).
     *
     * @param string $value Saisie.
     */
    private function toDate(string $value): ?DateTimeImmutable
    {
        $value = trim($value);
        foreach (self::FORMATS as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value);
            $errors = DateTimeImmutable::getLastErrors();
            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $date;
            }
        }

        return null;
    }
}
