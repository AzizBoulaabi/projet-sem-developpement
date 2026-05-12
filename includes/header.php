<?php
/**
 * =====================================================================
 * Fichier : includes/header.php
 * Rôle    : En-tête HTML commun à toutes les pages
 *           (DOCTYPE, menu de navigation, messages flash)
 * =====================================================================
 * Ce fichier est inclus en haut de chaque page via :
 *     require_once __DIR__ . '/../includes/header.php';
 *
 * Avantage : un seul endroit à modifier pour changer le menu, le logo,
 * la feuille de style, etc.  (principe DRY = Don't Repeat Yourself)
 * =====================================================================
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

// Titre par défaut si la page n'en a pas défini un
$titrePage = $titrePage ?? 'Budget Collaboratif';

// Utilisateur courant (ou null si non connecté)
$user = utilisateurCourant();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <!-- Responsive : adapte la largeur au mobile -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($titrePage) ?> - Budget Collaboratif</title>

    <!-- Feuille de style principale -->
    <link rel="stylesheet" href="assets/css/style.css">

    <!-- Chart.js pour les graphiques du tableau de bord (chargé depuis CDN) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<!-- ====================================================== -->
<!-- BARRE DE NAVIGATION                                     -->
<!-- ====================================================== -->
<nav class="navbar">
    <!-- Logo / nom de l'app -->
    <a href="index.php" class="logo">💰 Budget Collaboratif</a>

    <!-- Le menu varie selon que l'utilisateur est connecté ou non -->
    <ul class="menu">
        <?php if ($user): ?>
            <li><a href="dashboard.php">Tableau de bord</a></li>
            <li><a href="transactions.php">Transactions</a></li>
            <li><a href="budgets.php">Budgets</a></li>
            <li><a href="categories.php">Catégories</a></li>

            <?php /* Menu admin visible uniquement pour les administrateurs */ ?>
            <?php if ($user['role'] === 'admin'): ?>
                <li><a href="admin.php" class="admin-link">Administration</a></li>
            <?php endif; ?>

            <li class="user-menu">
                <a href="profile.php">👤 <?= h($user['prenom']) ?></a>
            </li>
            <li><a href="logout.php" class="logout-btn">Déconnexion</a></li>
        <?php else: ?>
            <li><a href="login.php">Connexion</a></li>
            <li><a href="register.php" class="btn-primary">Inscription</a></li>
        <?php endif; ?>
    </ul>
</nav>

<!-- ====================================================== -->
<!-- MESSAGES FLASH (succès, erreur, info)                   -->
<!-- ====================================================== -->
<?php $flashes = recupererFlash(); ?>
<?php if (!empty($flashes)): ?>
    <div class="flash-container">
        <?php foreach ($flashes as $msg): ?>
            <div class="flash flash-<?= h($msg['type']) ?>">
                <?= h($msg['message']) ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Début du contenu principal de la page -->
<main class="container">
