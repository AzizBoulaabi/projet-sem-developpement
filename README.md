# Budget Collaboratif - Application Web de Gestion de Budget Personnel

Application web de gestion collaborative de budget personnel développée dans le cadre
du Projet Semestriel 1 ING (cours aménagés).

## Sommaire
1. Description
2. Technologies utilisées
3. Architecture
4. Installation
5. Utilisation
6. Structure du projet

---

## 1. Description

Application permettant à plusieurs utilisateurs de :
- Créer un compte sécurisé (mot de passe haché)
- Gérer revenus et dépenses
- Organiser les transactions en catégories
- Définir des budgets individuels ou partagés (mensuels / hebdomadaires)
- Recevoir des alertes en cas de dépassement
- Visualiser un tableau de bord graphique
- Collaborer sur un budget commun (famille, colocation, événement…)

Deux rôles sont prévus : **Utilisateur** et **Administrateur**.

---

## 2. Technologies utilisées

| Couche       | Technologie               |
|--------------|---------------------------|
| Frontend     | HTML5, CSS3, JavaScript   |
| Graphiques   | Chart.js (via CDN)        |
| Backend      | PHP 8+ (PDO)              |
| Base données | MySQL 8 (ou MariaDB)      |
| Serveur      | Apache (XAMPP / LAMP)     |

Architecture en 3 couches : présentation, métier, données.

---

## 3. Architecture

```
Navigateur (HTML/CSS/JS)
        │
        ▼
   Serveur Apache + PHP  ←──→  MySQL (base "budget_db")
```

---

## 4. Installation

### Pré-requis
- PHP >= 8.0 avec extension PDO MySQL
- MySQL >= 5.7 ou MariaDB
- Apache (XAMPP, LAMPP, WAMP…)

### Étapes
1. Copier le dossier `budget-collaboratif/` dans `htdocs/` (XAMPP) ou `/var/www/html/` (Linux).
2. Démarrer Apache et MySQL.
3. Créer la base de données et importer le schéma :
   ```bash
   mysql -u root -p < sql/schema.sql
   ```
   ou via phpMyAdmin -> Importer le fichier `sql/schema.sql`.
4. Ouvrir `config/database.php` et vérifier les identifiants (host, user, password).
5. Accéder à l'application : `http://localhost/budget-collaboratif/public/`.

### Comptes de démonstration
- Administrateur : `admin@budget.local` / `Admin123!`
- Utilisateur    : `walid@budget.local` / `User123!`

---

## 5. Utilisation

1. S'inscrire ou se connecter.
2. Définir des catégories (ou utiliser les catégories par défaut).
3. Ajouter ses revenus et dépenses.
4. Créer un budget (individuel ou partagé).
5. Inviter d'autres utilisateurs sur un budget partagé.
6. Consulter le tableau de bord (camembert, courbe, indicateurs).

---

## 6. Structure du projet

```
budget-collaboratif/
├── config/
│   └── database.php          # Connexion PDO à MySQL
├── includes/
│   ├── header.php            # En-tête commun + menu
│   ├── footer.php            # Pied de page commun
│   ├── auth.php              # Helpers d'authentification & contrôle d'accès
│   └── functions.php         # Fonctions utilitaires (validation, alertes…)
├── public/
│   ├── index.php             # Page d'accueil
│   ├── register.php          # Inscription
│   ├── login.php             # Connexion
│   ├── logout.php            # Déconnexion
│   ├── dashboard.php         # Tableau de bord (graphiques)
│   ├── transactions.php      # Gestion des transactions
│   ├── budgets.php           # Gestion des budgets
│   ├── categories.php        # Gestion des catégories
│   ├── shared_budget.php     # Budget partagé (ajout de membres)
│   ├── profile.php           # Profil utilisateur
│   ├── admin.php             # Panneau d'administration
│   └── assets/
│       ├── css/style.css
│       └── js/app.js
├── api/
│   └── stats_api.php         # Endpoint JSON pour le tableau de bord
├── sql/
│   └── schema.sql            # Création de la base + jeu d'essai
└── README.md
```

---

## Sécurité

- Mots de passe hachés avec `password_hash()` (bcrypt).
- Requêtes préparées PDO -> protection contre l'injection SQL.
- `htmlspecialchars()` sur toutes les sorties -> protection XSS.
- Jeton CSRF sur les formulaires sensibles.
- Sessions PHP pour l'authentification.
- Contrôle d'accès basé sur les rôles (RBAC).
