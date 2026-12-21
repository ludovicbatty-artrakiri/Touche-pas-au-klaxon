<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Icônes SVG en ligne (extraites de Bootstrap Icons, licence MIT).
 *
 * Utiliser des SVG en ligne évite toute dépendance à une police d'icônes
 * ou à un CDN (l'application est déployée sur un intranet).
 */
final class Icon
{
    private const PATHS = [
        'eye' => 'M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8zM8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0',
        'edit' => 'M15.502 1.94a.5.5 0 0 1 0 .706L14.459 3.69l-2-2L13.502.646a.5.5 0 0 1 .707 0l1.293 1.293zm-1.75 2.456-2-2L4.939 9.21a.5.5 0 0 0-.121.196l-.805 2.414a.25.25 0 0 0 .316.316l2.414-.805a.5.5 0 0 0 .196-.12l6.813-6.814zM1 13.5A1.5 1.5 0 0 0 2.5 15h11a1.5 1.5 0 0 0 1.5-1.5v-6a.5.5 0 0 0-1 0v6a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-11a.5.5 0 0 1 .5-.5H9a.5.5 0 0 0 0-1H2.5A1.5 1.5 0 0 0 1 2.5z',
        'trash' => 'M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0zM14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4zM2.5 3h11V2h-11z',
    ];

    /**
     * Retourne le code SVG d'une icône.
     *
     * @param string $name  Nom : `eye`, `edit` ou `trash`.
     * @param string $label Libellé accessible (lu par les lecteurs d'écran).
     *
     * @throws \InvalidArgumentException Si l'icône n'existe pas.
     */
    public static function render(string $name, string $label = ''): string
    {
        if (!isset(self::PATHS[$name])) {
            throw new \InvalidArgumentException(sprintf('Icône inconnue : %s', $name));
        }

        $aria = $label === ''
            ? 'aria-hidden="true"'
            : 'role="img" aria-label="' . View::e($label) . '"';

        return sprintf(
            '<svg class="icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" %s focusable="false"><path fill-rule="evenodd" d="%s"/></svg>',
            $aria,
            self::PATHS[$name]
        );
    }
}
