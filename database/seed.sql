-- ============================================================================
-- Touche pas au klaxon - Jeu d'essais (données d'alimentation initiale)
-- Usage : mysql -u root -p touche_pas_au_klaxon < database/seed.sql
--
-- Comptes de test :
--   Administrateur : admin@email.fr              / Admin2024!
--   Utilisateurs   : <email de la liste RH>      / Klaxon2024!   (ex. alexandre.martin@email.fr)
-- (les mots de passe sont stockés sous forme de hash bcrypt)
-- ============================================================================

SET NAMES utf8mb4;
USE touche_pas_au_klaxon;

-- Ordre inverse des dépendances, puis réinitialisation des compteurs
DELETE FROM trajets;
DELETE FROM utilisateurs;
DELETE FROM agences;
ALTER TABLE trajets AUTO_INCREMENT = 1;
ALTER TABLE utilisateurs AUTO_INCREMENT = 1;
ALTER TABLE agences AUTO_INCREMENT = 1;

-- Agences (annexe : agences.txt)
INSERT INTO agences (nom) VALUES
    ('Paris'),
    ('Lyon'),
    ('Marseille'),
    ('Toulouse'),
    ('Nice'),
    ('Nantes'),
    ('Strasbourg'),
    ('Montpellier'),
    ('Bordeaux'),
    ('Lille'),
    ('Rennes'),
    ('Reims');

-- Utilisateurs (annexe : users.txt) + compte administrateur
INSERT INTO utilisateurs (nom, prenom, telephone, email, mot_de_passe, role) VALUES
    ('Martin', 'Alexandre', '0612345678', 'alexandre.martin@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Dubois', 'Sophie', '0698765432', 'sophie.dubois@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Bernard', 'Julien', '0622446688', 'julien.bernard@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Moreau', 'Camille', '0611223344', 'camille.moreau@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Lefèvre', 'Lucie', '0777889900', 'lucie.lefevre@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Leroy', 'Thomas', '0655443322', 'thomas.leroy@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Roux', 'Chloé', '0633221199', 'chloe.roux@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Petit', 'Maxime', '0766778899', 'maxime.petit@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Garnier', 'Laura', '0688776655', 'laura.garnier@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Dupuis', 'Antoine', '0744556677', 'antoine.dupuis@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Lefebvre', 'Emma', '0699887766', 'emma.lefebvre@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Fontaine', 'Louis', '0655667788', 'louis.fontaine@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Chevalier', 'Clara', '0788990011', 'clara.chevalier@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Robin', 'Nicolas', '0644332211', 'nicolas.robin@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Gauthier', 'Marine', '0677889922', 'marine.gauthier@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Fournier', 'Pierre', '0722334455', 'pierre.fournier@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Girard', 'Sarah', '0688665544', 'sarah.girard@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Lambert', 'Hugo', '0611223366', 'hugo.lambert@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Masson', 'Julie', '0733445566', 'julie.masson@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Henry', 'Arthur', '0666554433', 'arthur.henry@email.fr', '$2y$10$lyO6psTCv2D.pFYdU6oK0.cVa//QKW4T5xLCpfRpW0iu/P0jTdhx.', 'USER'),
    ('Administrateur', 'Admin', '0600000000', 'admin@email.fr', '$2y$10$VmLL79WjEd63SjeJVJXynO4ktkWzJ7nMYT/PemB0qKffDYb5HURK.', 'ADMIN');

-- Trajets d'exemple (dates relatives à la date d'exécution du script, donc toujours futures)
-- Un trajet complet (0 place) et un trajet passé servent à vérifier le filtrage de la page d'accueil.
INSERT INTO trajets (agence_depart_id, agence_arrivee_id, date_depart, date_arrivee, places_total, places_dispo, auteur_id) VALUES
    (1, 2, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '07:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '07:30:00'), INTERVAL 120 MINUTE), 4, 3, 1),
    (2, 3, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:00:00'), INTERVAL 105 MINUTE), 3, 2, 2),
    (1, 10, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '08:15:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '08:15:00'), INTERVAL 90 MINUTE), 4, 4, 3),
    (4, 9, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '13:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '13:00:00'), INTERVAL 120 MINUTE), 3, 1, 4),
    (6, 11, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 3 DAY), '17:45:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 3 DAY), '17:45:00'), INTERVAL 60 MINUTE), 4, 2, 5),
    (3, 5, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 3 DAY), '10:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 3 DAY), '10:30:00'), INTERVAL 120 MINUTE), 2, 2, 6),
    (7, 12, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 4 DAY), '06:50:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 4 DAY), '06:50:00'), INTERVAL 180 MINUTE), 4, 3, 7),
    (8, 4, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 5 DAY), '14:20:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 5 DAY), '14:20:00'), INTERVAL 150 MINUTE), 3, 3, 1),
    (9, 1, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 6 DAY), '07:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 6 DAY), '07:00:00'), INTERVAL 210 MINUTE), 4, 2, 8),
    (10, 1, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 7 DAY), '18:10:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 7 DAY), '18:10:00'), INTERVAL 90 MINUTE), 3, 1, 2),
    (11, 6, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 8 DAY), '12:00:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 8 DAY), '12:00:00'), INTERVAL 60 MINUTE), 4, 4, 9),
    (2, 1, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 9 DAY), '16:30:00'), DATE_ADD(TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 9 DAY), '16:30:00'), INTERVAL 120 MINUTE), 3, 0, 10),
    (1, 12, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '08:00:00'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:00:00'), 3, 2, 11);
