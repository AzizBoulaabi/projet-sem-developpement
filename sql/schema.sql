-- =====================================================================
-- Fichier : schema.sql
-- Rôle    : Création de la base de données du projet "Budget Collaboratif"
-- SGBD    : MySQL 8 / MariaDB
-- Auteur  : Projet Semestriel 1 ING
-- =====================================================================
-- Ce script :
--   1. Crée la base de données "budget_db"
--   2. Crée les tables (utilisateurs, catégories, budgets, transactions…)
--   3. Insère un jeu de données par défaut (catégories + 2 comptes test)
-- =====================================================================

-- Suppression de l'ancienne base si elle existe (utile en phase de dev)
DROP DATABASE IF EXISTS budget_db;

-- Création de la base avec encodage UTF-8 complet (supporte les emojis & accents)
CREATE DATABASE budget_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE budget_db;

-- =====================================================================
-- Table : utilisateurs
-- Stocke les comptes (rôle = 'user' ou 'admin')
-- Le champ 'statut' permet à l'admin de valider/désactiver un compte
-- =====================================================================
CREATE TABLE utilisateurs (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(50)  NOT NULL,
    prenom          VARCHAR(50)  NOT NULL,
    email           VARCHAR(120) NOT NULL UNIQUE,        -- identifiant de connexion
    mot_de_passe    VARCHAR(255) NOT NULL,               -- hash bcrypt (jamais le mdp en clair)
    role            ENUM('user', 'admin') DEFAULT 'user',
    statut          ENUM('en_attente', 'actif', 'suspendu', 'suppression_demandee') DEFAULT 'actif',
    date_creation   DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================================
-- Table : categories
-- Catégories de transactions (logement, transport, etc.)
-- utilisateur_id = NULL  =>  catégorie par défaut (visible par tous)
-- utilisateur_id renseigné => catégorie personnalisée
-- =====================================================================
CREATE TABLE categories (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(50) NOT NULL,
    couleur         VARCHAR(7)  DEFAULT '#3498db',   -- couleur hex pour les graphiques
    icone           VARCHAR(50) DEFAULT 'tag',       -- nom d'icône optionnel
    utilisateur_id  INT NULL,                        -- NULL = catégorie système
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- Table : budgets
-- Un budget = un plafond financier sur une période donnée
-- type = 'individuel' (1 propriétaire) ou 'partage' (plusieurs membres)
-- =====================================================================
CREATE TABLE budgets (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nom             VARCHAR(100) NOT NULL,
    type            ENUM('individuel', 'partage') DEFAULT 'individuel',
    plafond_global  DECIMAL(12, 2) NOT NULL,         -- limite totale du budget
    periode         ENUM('mensuel', 'hebdomadaire', 'personnalise') DEFAULT 'mensuel',
    date_debut      DATE NOT NULL,
    date_fin        DATE NOT NULL,
    seuil_alerte    INT DEFAULT 80,                  -- % à partir duquel on alerte
    proprietaire_id INT NOT NULL,                    -- créateur du budget
    date_creation   DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (proprietaire_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- Table : budget_membres (table d'association N-N)
-- Permet à plusieurs utilisateurs de participer à un budget partagé
-- =====================================================================
CREATE TABLE budget_membres (
    budget_id       INT NOT NULL,
    utilisateur_id  INT NOT NULL,
    role_membre     ENUM('editeur', 'lecteur') DEFAULT 'editeur',
    date_ajout      DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (budget_id, utilisateur_id),
    FOREIGN KEY (budget_id)      REFERENCES budgets(id)      ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- Table : plafonds_categorie
-- Permet de fixer un plafond spécifique par catégorie pour un budget
-- (Ex : sur ce budget mensuel, max 200€ en "loisirs")
-- =====================================================================
CREATE TABLE plafonds_categorie (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    budget_id       INT NOT NULL,
    categorie_id    INT NOT NULL,
    plafond         DECIMAL(12, 2) NOT NULL,
    FOREIGN KEY (budget_id)    REFERENCES budgets(id)    ON DELETE CASCADE,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- Table : transactions
-- Une transaction = un mouvement d'argent (revenu ou dépense)
-- budget_id peut être NULL si l'utilisateur n'a pas (encore) lié la
-- transaction à un budget précis
-- =====================================================================
CREATE TABLE transactions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    type            ENUM('revenu', 'depense') NOT NULL,
    montant         DECIMAL(12, 2) NOT NULL CHECK (montant > 0),
    description     VARCHAR(255),
    date_transaction DATE NOT NULL,
    categorie_id    INT NOT NULL,
    utilisateur_id  INT NOT NULL,                    -- auteur de la transaction
    budget_id       INT NULL,                        -- budget auquel elle est rattachée
    date_creation   DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id)   REFERENCES categories(id),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (budget_id)      REFERENCES budgets(id)      ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
-- Table : commentaires
-- Un membre peut commenter une transaction (utile en budget partagé)
-- =====================================================================
CREATE TABLE commentaires (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id  INT NOT NULL,
    utilisateur_id  INT NOT NULL,
    contenu         TEXT NOT NULL,
    date_creation   DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- DONNÉES PAR DÉFAUT
-- =====================================================================

-- Catégories système (utilisateur_id = NULL => visibles par tous)
INSERT INTO categories (nom, couleur, icone, utilisateur_id) VALUES
('Alimentation', '#e74c3c', 'utensils', NULL),
('Transport',    '#3498db', 'car',      NULL),
('Logement',     '#9b59b6', 'home',     NULL),
('Santé',        '#1abc9c', 'heart',    NULL),
('Loisirs',      '#f39c12', 'gamepad',  NULL),
('Études',       '#2ecc71', 'book',     NULL),
('Salaire',      '#27ae60', 'wallet',   NULL),
('Autres',       '#95a5a6', 'tag',      NULL);

-- Comptes de démonstration
-- IMPORTANT : les hashes ci-dessous correspondent à :
--   - admin@budget.local => mot de passe "Admin123!"
--   - walid@budget.local => mot de passe "User123!"
-- Hash généré avec password_hash($pwd, PASSWORD_BCRYPT)
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, statut) VALUES
('Admin',    'Super',  'admin@budget.local',
 '$2y$10$wH6V9JZP3hSjQv0Yk8GqEeQk1mZx9X8Lq0fK3eP5J7B6cN4tV0sZa',
 'admin', 'actif'),
('Ghouili',  'Walid',  'walid@budget.local',
 '$2y$10$Y4hQrM5tV0nP9wK2bX8jHePqLz6cE3sFvU1aR0yO7iD4mN9lT6gWe',
 'user',  'actif');

-- NOTE : Pour régénérer ces hash localement, exécuter :
--   php -r "echo password_hash('Admin123!', PASSWORD_BCRYPT);"
-- Puis remplacer la valeur ci-dessus.
