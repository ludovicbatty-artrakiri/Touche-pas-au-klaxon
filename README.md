# Touche pas au klaxon

Application intranet de **covoiturage inter-sites** : elle diffuse les trajets prévus entre les agences de
l'entreprise afin d'améliorer le taux d'occupation des véhicules.

Projet réalisé en **PHP 8 (architecture MVC)**, **MySQL / MariaDB**, **Bootstrap 5 + Sass**, avec le routeur
[izniburak/router](https://packagist.org/packages/izniburak/router), des tests **PHPUnit** et une analyse statique **PHPStan** (niveau 8).

## Fonctionnalités

| Profil | Possibilités |
|---|---|
| **Visiteur** | Voir la liste des trajets à venir qui ont encore des places (tri par départ croissant). Se connecter. |
| **Utilisateur connecté** | Tout ce qui précède + voir le détail d'un trajet (contact, téléphone, email, places totales) dans une fenêtre modale, **proposer** un trajet, **modifier / supprimer ses propres trajets**. |
| **Administrateur** | Tableau de bord : lister les utilisateurs, **lister / créer / modifier / supprimer les agences**, lister et **supprimer les trajets**. |

Après toute écriture en base, l'utilisateur est **redirigé vers la liste** concernée avec un **message flash** de réussite.

## Prérequis

- PHP **8.1+** avec les extensions `pdo_mysql` et `mbstring`
- [Composer](https://getcomposer.org/)
- MySQL 8 ou MariaDB 10.5+
- (facultatif) Node.js 18+ pour recompiler le Sass — les fichiers CSS/JS compilés sont déjà fournis dans `public/assets`

## Installation

```bash
# 1. Récupérer le projet
git clone <URL_DU_DEPOT> touche-pas-au-klaxon
cd touche-pas-au-klaxon

# 2. Installer les dépendances PHP
composer install

# 3. Configurer l'environnement
cp .env.example .env          # puis adapter DB_USER / DB_PASSWORD si besoin

# 4. Créer la base, un utilisateur MySQL dédié, puis les tables et le jeu d'essais
mysql -u root -p < database/schema.sql
mysql -u root -p -e "CREATE USER IF NOT EXISTS 'klaxon'@'localhost' IDENTIFIED BY 'klaxon_secret';
                     GRANT ALL ON touche_pas_au_klaxon.* TO 'klaxon'@'localhost';
                     CREATE DATABASE IF NOT EXISTS touche_pas_au_klaxon_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                     GRANT ALL ON touche_pas_au_klaxon_test.* TO 'klaxon'@'localhost';"
mysql -u root -p < database/seed.sql

# 5. Lancer l'application
composer start                # équivaut à : php -S localhost:4000 -t public
```

Ouvrir ensuite **http://localhost:4000**.

> Avec Apache : faire pointer le `DocumentRoot` sur le dossier `public/` (le fichier `.htaccess` fourni gère la réécriture d'URL, `mod_rewrite` requis).

### Comptes de démonstration

| Rôle | Identifiant (email) | Mot de passe |
|---|---|---|
| Administrateur | `admin@email.fr` | `Admin2024!` |
| Utilisateur | `alexandre.martin@email.fr` | `Klaxon2024!` |

Les 20 employés du fichier RH partagent le mot de passe `Klaxon2024!` (jeu d'essais uniquement).

## Recompiler les styles (facultatif)

```bash
npm install
npm run build        # compile scss/main.scss -> public/assets/css/main.css et copie le JS de Bootstrap
```

La palette imposée est définie **uniquement** dans `scss/_variables.scss` (variables Bootstrap `$primary`, `$secondary`,
`$dark`, `$light`, `$danger`, `$success`). Un futur site de l'intranet n'a qu'à modifier ces 6 lignes pour changer d'identité visuelle.

## Tests et qualité

```bash
composer test         # 49 tests PHPUnit (base dédiée touche_pas_au_klaxon_test, recréée automatiquement)
composer phpstan      # analyse statique, niveau 8
tests/smoke.sh        # parcours HTTP complet (visiteur, utilisateur, admin) sur l'application lancée
```

⚠️ Les tests **vident les tables de la base de test** (`DB_TEST_NAME`). Ils refusent de s'exécuter si elle est identique à `DB_NAME`.

## Architecture

```
public/            Seul dossier exposé au web : index.php (contrôleur frontal), assets compilés, .htaccess
config/routes.php  Déclaration de toutes les routes (routeur izniburak/router)
src/Core/          Noyau réutilisable : Env, Database, Session (+flash), Csrf, Auth, View, Icon, Controller de base
src/Controller/    Auth, Trajet, Admin, Error  -> reçoivent la requête, appellent modèles et vues, retournent une Response
src/Model/         Utilisateur, Agence, Trajet -> accès SQL (PDO, requêtes préparées uniquement)
src/Validation/    Règles de cohérence (TrajetValidator, AgenceValidator)
src/View/          Gabarits PHP (layout, partials, pages) - toute donnée est échappée avec View::e()
scss/              Sass : palette (_variables.scss), styles de l'application (_app.scss), point d'entrée (main.scss)
database/          schema.sql (création) et seed.sql (jeu d'essais)
tests/             PHPUnit (tests/Unit) + test de bout en bout (smoke.sh)
docs/              MLD, MCD
```

Flux d'une requête : `public/index.php` → routeur → fonction de `config/routes.php` → **Contrôleur** → **Modèle** (SQL) →
**Vue** (HTML) → `Response`.

### Réutilisation par les futurs sites de l'intranet

`src/Core` ne contient **aucune logique métier** : copier ce dossier, `scss/`, `public/` et le layout suffit à démarrer
un nouveau site (achats groupés, billetterie…) avec la même base technique (config, base de données, session, CSRF, authentification, vues).
Seuls `src/Model`, `src/Controller`, `src/View` et `config/routes.php` sont propres à ce site.

### Ajouter une page (pas à pas)

1. Créer (ou compléter) un **modèle** dans `src/Model` pour la requête SQL.
2. Ajouter une **action** dans un contrôleur de `src/Controller` ; la protéger avec `requireLogin()` / `requireAdmin()` ; pour un POST, appeler `checkCsrf()`.
3. Créer la **vue** dans `src/View` (échapper avec `View::e()`, formulaires avec le champ caché `_token`).
4. Déclarer la **route** dans `config/routes.php`.
5. Écrire le test PHPUnit correspondant, puis lancer `composer test && composer phpstan`.

## Sécurité

- Mots de passe stockés en **bcrypt** (`password_hash`), identifiants vérifiés avec `password_verify`, session régénérée à la connexion.
- Requêtes SQL **préparées** (aucune concaténation de données saisies) ; échappement systématique en sortie (XSS).
- **Jeton CSRF** sur tous les formulaires d'écriture, y compris la déconnexion et les suppressions.
- Contrôle d'accès côté serveur : seul l'auteur modifie/supprime son trajet, seul l'administrateur accède à `/admin`.
- Contraintes d'intégrité également portées par la base (clés étrangères, `CHECK`, unicité).

## Règles métier

- Accueil : trajets dont le **départ est à venir** et qui ont **au moins une place disponible**, par départ croissant.
- Création / modification : agences de départ et d'arrivée **différentes**, arrivée **après** le départ, départ dans le futur (création),
  places totales de 1 à 9, places disponibles de 0 au total.
- Une agence **utilisée par un trajet ne peut pas être supprimée**.
- Les employés viennent du SI RH : l'application ne les crée, modifie ni supprime jamais.
