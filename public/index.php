<?php
/**
 * =====================================================================
 * Fichier : public/index.php
 * Rôle    : Page d'accueil publique
 * =====================================================================
 * Si l'utilisateur est déjà connecté, on le redirige directement vers
 * son tableau de bord. Sinon on lui présente l'application.
 * =====================================================================
 */

require_once __DIR__ . '/../includes/auth.php';

// Redirection vers le tableau de bord si déjà connecté
if (estConnecte()) {
    header('Location: dashboard.php');
    exit;
}

$titrePage = 'Accueil';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="hero">
    <h1>Gérez votre budget. Ensemble.</h1>
    <p class="hero-subtitle">
        Suivez vos revenus, dépenses et budgets partagés en quelques clics.
        Parfait pour les colocataires, familles ou groupes d'amis.
    </p>
    <div class="hero-actions">
        <a href="register.php" class="btn btn-primary btn-large">Créer un compte</a>
        <a href="login.php"    class="btn btn-secondary btn-large">Se connecter</a>
    </div>
</section>

<!-- Présentation des fonctionnalités principales -->
<section class="features">
    <div class="feature-card">
        <div class="feature-icon">📊</div>
        <h3>Tableau de bord</h3>
        <p>Visualisez vos finances avec des graphiques clairs.</p>
    </div>
    <div class="feature-card">
        <div class="feature-icon">👥</div>
        <h3>Budgets partagés</h3>
        <p>Collaborez sur un budget commun en famille ou colocation.</p>
    </div>
    <div class="feature-card">
        <div class="feature-icon">🔔</div>
        <h3>Alertes intelligentes</h3>
        <p>Soyez prévenu quand vous approchez de votre plafond.</p>
    </div>
    <div class="feature-card">
        <div class="feature-icon">🔒</div>
        <h3>Sécurisé</h3>
        <p>Mots de passe hachés, sessions protégées, accès contrôlé.</p>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
