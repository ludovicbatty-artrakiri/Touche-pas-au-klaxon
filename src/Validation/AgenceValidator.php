<?php

declare(strict_types=1);

namespace App\Validation;

use App\Model\AgenceModel;

/**
 * Contrôles du nom d'une agence : obligatoire, 100 caractères maximum, unique.
 */
final class AgenceValidator
{
    /** Longueur maximale du nom (alignée sur la colonne `agences.nom`). */
    public const MAX_LENGTH = 100;

    /**
     * @param AgenceModel $agences Pour vérifier l'unicité du nom.
     */
    public function __construct(private AgenceModel $agences)
    {
    }

    /**
     * Valide un nom d'agence.
     *
     * @param string   $nom       Nom saisi.
     * @param int|null $ignoreId  Identifiant de l'agence en cours de modification
     *                            (elle peut conserver son propre nom).
     *
     * @return string|null Message d'erreur, ou null si le nom est valide.
     */
    public function validate(string $nom, ?int $ignoreId = null): ?string
    {
        $nom = trim($nom);

        if ($nom === '') {
            return "Le nom de l'agence est obligatoire.";
        }
        if (mb_strlen($nom) > self::MAX_LENGTH) {
            return sprintf("Le nom de l'agence ne doit pas dépasser %d caractères.", self::MAX_LENGTH);
        }

        $existing = $this->agences->findByName($nom);
        if ($existing !== null && $existing['id'] !== $ignoreId) {
            return 'Une agence portant ce nom existe déjà.';
        }

        return null;
    }
}
