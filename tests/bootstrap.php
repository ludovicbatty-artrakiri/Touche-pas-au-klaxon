<?php

declare(strict_types=1);

/**
 * Amorçage des tests PHPUnit.
 *
 * Les tests utilisent une base DÉDIÉE (DB_TEST_NAME dans .env), recréée à
 * partir de database/schema.sql : la base de développement n'est jamais touchée.
 */

use App\Core\Database;
use App\Core\Env;

$root = dirname(__DIR__);

require $root . '/vendor/autoload.php';

Env::load($root . '/.env');
date_default_timezone_set('Europe/Paris');

// View::url() s'appuie sur SCRIPT_NAME : on simule un déploiement à la racine.
$_SERVER['SCRIPT_NAME'] = '/index.php';

$testDatabase = Env::get('DB_TEST_NAME', 'touche_pas_au_klaxon_test');
if ($testDatabase === Env::get('DB_NAME', 'touche_pas_au_klaxon')) {
    fwrite(STDERR, "DB_TEST_NAME doit être différent de DB_NAME : les tests vident les tables.\n");
    exit(1);
}

$pdo = Database::create(
    Env::get('DB_HOST', '127.0.0.1'),
    Env::get('DB_PORT', '3306'),
    $testDatabase,
    Env::get('DB_USER', 'root'),
    Env::get('DB_PASSWORD', '')
);

// Recrée les tables de la base de test à partir du script officiel
// (sans les lignes CREATE DATABASE / USE qui visent la base réelle).
$schema = (string) file_get_contents($root . '/database/schema.sql');
$schema = (string) preg_replace('/^\s*(CREATE DATABASE|USE)\b[^;]*;/mi', '', $schema);
foreach (array_filter(array_map('trim', explode(';', (string) preg_replace('/--[^\n]*/', '', $schema)))) as $statement) {
    $pdo->exec($statement);
}

Database::setConnection($pdo);
