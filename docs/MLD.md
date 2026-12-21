# Modèle logique de données (MLD) - Touche pas au klaxon

Notation : clé primaire soulignée par `#PK`, clé étrangère précédée de `#FK`.

```
AGENCE (
    id            INT UNSIGNED      #PK  AUTO_INCREMENT,
    nom           VARCHAR(100)      NOT NULL  UNIQUE
)

UTILISATEUR (
    id            INT UNSIGNED      #PK  AUTO_INCREMENT,
    nom           VARCHAR(100)      NOT NULL,
    prenom        VARCHAR(100)      NOT NULL,
    telephone     VARCHAR(20)       NOT NULL,
    email         VARCHAR(190)      NOT NULL  UNIQUE,
    mot_de_passe  VARCHAR(255)      NOT NULL,            -- hash bcrypt
    role          ENUM('USER','ADMIN') NOT NULL DEFAULT 'USER'
)

TRAJET (
    id                 INT UNSIGNED      #PK  AUTO_INCREMENT,
    #FK agence_depart_id   INT UNSIGNED  NOT NULL  -> AGENCE(id),
    #FK agence_arrivee_id  INT UNSIGNED  NOT NULL  -> AGENCE(id),
    date_depart        DATETIME          NOT NULL,
    date_arrivee       DATETIME          NOT NULL,
    places_total       TINYINT UNSIGNED  NOT NULL,
    places_dispo       TINYINT UNSIGNED  NOT NULL,
    #FK auteur_id      INT UNSIGNED      NOT NULL  -> UTILISATEUR(id)
)
```

Contraintes d'intégrité :

| Contrainte | Règle |
|---|---|
| `fk_trajets_agence_depart` | `TRAJET.agence_depart_id` -> `AGENCE.id`, `ON DELETE RESTRICT` |
| `fk_trajets_agence_arrivee` | `TRAJET.agence_arrivee_id` -> `AGENCE.id`, `ON DELETE RESTRICT` |
| `fk_trajets_auteur` | `TRAJET.auteur_id` -> `UTILISATEUR.id`, `ON DELETE CASCADE` |
| `ck_trajets_agences` | `agence_depart_id <> agence_arrivee_id` |
| `ck_trajets_dates` | `date_arrivee > date_depart` |
| `ck_trajets_places` | `places_total >= 1 AND places_dispo <= places_total` |
