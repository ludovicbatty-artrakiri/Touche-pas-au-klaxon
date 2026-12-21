<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Moteur de vues minimaliste basé sur des gabarits PHP.
 *
 * Un gabarit (`src/View/<nom>.php`) est rendu dans un « layout »
 * (`src/View/layout.php`) qui reçoit le HTML dans la variable `$content`.
 * Toutes les variables passées sont disponibles dans le gabarit.
 *
 * Dans les gabarits, TOUJOURS échapper les données avec {@see View::e()}.
 */
final class View
{
    /**
     * Rend un gabarit, éventuellement dans le layout général.
     *
     * @param string               $template Nom du gabarit sans extension (ex. `trajet/index`).
     * @param array<string, mixed> $data     Variables transmises au gabarit.
     * @param string|null          $layout   Layout à utiliser (null = sans layout).
     *
     * @throws \RuntimeException Si le gabarit est introuvable.
     */
    public static function render(string $template, array $data = [], ?string $layout = 'layout'): string
    {
        $content = self::capture($template, $data);
        if ($layout === null) {
            return $content;
        }

        return self::capture($layout, $data + ['content' => $content]);
    }

    /**
     * Échappe une valeur pour l'afficher en HTML (protection XSS).
     *
     * @param scalar|null $value Valeur à afficher.
     */
    public static function e(string|int|float|bool|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Formate la partie date d'un DATETIME SQL (`jj/mm/aa`).
     *
     * @param string $datetime Valeur `Y-m-d H:i:s`.
     */
    public static function date(string $datetime): string
    {
        return (new \DateTimeImmutable($datetime))->format('d/m/y');
    }

    /**
     * Formate la partie heure d'un DATETIME SQL (`hh:mm`).
     *
     * @param string $datetime Valeur `Y-m-d H:i:s`.
     */
    public static function time(string $datetime): string
    {
        return (new \DateTimeImmutable($datetime))->format('H:i');
    }

    /**
     * Construit une URL interne en tenant compte d'un éventuel sous-dossier d'installation.
     *
     * @param string $path Chemin commençant par `/` (ex. `/trajets/creer`).
     */
    public static function url(string $path = '/'): string
    {
        return self::basePath() . '/' . ltrim($path, '/');
    }

    /**
     * URL d'un fichier du dossier `public/assets`.
     *
     * @param string $path Chemin relatif (ex. `css/main.css`).
     */
    public static function asset(string $path): string
    {
        return self::url('assets/' . ltrim($path, '/'));
    }

    /**
     * Sous-dossier dans lequel `index.php` est servi (vide à la racine du serveur).
     */
    public static function basePath(): string
    {
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $dir = is_string($script) ? str_replace('\\', '/', dirname($script)) : '';

        return ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
    }

    /**
     * Inclut le gabarit et retourne son rendu.
     *
     * @param string               $template Nom du gabarit.
     * @param array<string, mixed> $data     Variables du gabarit.
     */
    private static function capture(string $template, array $data): string
    {
        $file = dirname(__DIR__) . '/View/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException(sprintf('Vue introuvable : %s', $template));
        }

        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return (string) ob_get_clean();
    }
}
