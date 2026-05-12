<?php
/**
 * =====================================================================
 * Fichier : public/admin.php
 * Rôle    : Panneau d'administration (réservé aux admins)
 * =====================================================================
 * L'administrateur peut :
 *   - lister tous les utilisateurs
 *   - changer leur rôle (user <-> admin)
 *   - valider une demande de suppression de compte
 *   - suspendre / réactiver un compte
 *   - consulter quelques statistiques globales
 * =====================================================================
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

exigerAdmin(); // bloque l'accès si pas admin
$admin = utilisateurCourant();
$pdo   = getPDO();

// --- Changement de rôle ---
if (($_GET['action'] ?? '') === 'role' && isset($_GET['id'], $_GET['nouveau'])) {
    $id      = (int)$_GET['id'];
    $nouveau = $_GET['nouveau'] === 'admin' ? 'admin' : 'user';

    // Sécurité : un admin ne peut pas se dégrader lui-même
    // (ça pourrait laisser l'app sans aucun admin)
    if ($id === $admin['id']) {
        flash('erreur', "Vous ne pouvez pas modifier votre propre rôle.");
    } else {
        $pdo->prepare("UPDATE utilisateurs SET role = ? WHERE id = ?")
            ->execute([$nouveau, $id]);
        flash('succes', "Rôle modifié.");
    }
    header('Location: admin.php');
    exit;
}

// --- Validation de suppression de compte ---
if (($_GET['action'] ?? '') === 'valider_suppression' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    // Vérifie qu'une demande de suppression a bien été faite
    $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE id = ? AND statut = 'suppression_demandee'");
    $stmt->execute([$id]);
    if ($stmt->fetch()) {
        $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?")->execute([$id]);
        flash('succes', "Compte supprimé.");
    } else {
        flash('erreur', "Aucune demande de suppression pour ce compte.");
    }
    header('Location: admin.php');
    exit;
}

// --- Suspendre / réactiver ---
if (($_GET['action'] ?? '') === 'statut' && isset($_GET['id'], $_GET['nouveau'])) {
    $id      = (int)$_GET['id'];
    $nouveau = in_array($_GET['nouveau'], ['actif', 'suspendu'], true)
               ? $_GET['nouveau'] : 'actif';
    if ($id !== $admin['id']) {
        $pdo->prepare("UPDATE utilisateurs SET statut = ? WHERE id = ?")
            ->execute([$nouveau, $id]);
        flash('succes', "Statut mis à jour.");
    }
    header('Location: admin.php');
    exit;
}

// --- Récupération des utilisateurs (hors admin courant pour les actions) ---
$utilisateurs = $pdo->query("
    SELECT id, nom, prenom, email, role, statut, date_creation
    FROM utilisateurs
    ORDER BY date_creation DESC
")->fetchAll();

// --- Statistiques globales ---
$stats = [
    'nb_utilisateurs'  => (int)$pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn(),
    'nb_budgets'       => (int)$pdo->query("SELECT COUNT(*) FROM budgets")->fetchColumn(),
    'nb_transactions'  => (int)$pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn(),
    'total_depenses'   => (float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM transactions WHERE type='depense'")->fetchColumn(),
];

$titrePage = 'Administration';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-titre">Panneau d'administration</h1>

<!-- ===== Statistiques globales ===== -->
<section class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-label">Utilisateurs</div>
        <div class="kpi-valeur"><?= h($stats['nb_utilisateurs']) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Budgets</div>
        <div class="kpi-valeur"><?= h($stats['nb_budgets']) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Transactions</div>
        <div class="kpi-valeur"><?= h($stats['nb_transactions']) ?></div>
    </div>
    <div class="kpi-card">
        <div class="kpi-label">Total dépenses</div>
        <div class="kpi-valeur"><?= h(formaterMontant($stats['total_depenses'])) ?></div>
    </div>
</section>

<!-- ===== Liste des utilisateurs ===== -->
<section class="bloc">
    <h2>Utilisateurs</h2>
    <table class="table">
        <thead>
            <tr>
                <th>Nom</th><th>Email</th><th>Rôle</th>
                <th>Statut</th><th>Inscrit le</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($utilisateurs as $u): ?>
                <tr>
                    <td><?= h($u['prenom'] . ' ' . $u['nom']) ?></td>
                    <td><?= h($u['email']) ?></td>
                    <td><?= h($u['role']) ?></td>
                    <td>
                        <span class="badge
                            <?= $u['statut']==='actif' ? 'badge-vert' :
                               ($u['statut']==='suspendu' ? 'badge-rouge' : 'badge-orange') ?>">
                            <?= h($u['statut']) ?>
                        </span>
                    </td>
                    <td><?= h(formaterDate($u['date_creation'])) ?></td>
                    <td>
                        <?php if ($u['id'] !== $admin['id']): ?>
                            <!-- Bascule de rôle -->
                            <?php $nv = $u['role'] === 'admin' ? 'user' : 'admin'; ?>
                            <a href="?action=role&id=<?= (int)$u['id'] ?>&nouveau=<?= $nv ?>"
                               class="btn-small">→ <?= $nv ?></a>

                            <!-- Suspendre / réactiver -->
                            <?php if ($u['statut'] === 'suspendu'): ?>
                                <a href="?action=statut&id=<?= (int)$u['id'] ?>&nouveau=actif"
                                   class="btn-small">Réactiver</a>
                            <?php else: ?>
                                <a href="?action=statut&id=<?= (int)$u['id'] ?>&nouveau=suspendu"
                                   class="btn-small btn-danger">Suspendre</a>
                            <?php endif; ?>

                            <!-- Validation de suppression -->
                            <?php if ($u['statut'] === 'suppression_demandee'): ?>
                                <a href="?action=valider_suppression&id=<?= (int)$u['id'] ?>"
                                   class="btn-small btn-danger"
                                   onclick="return confirm('Supprimer définitivement ce compte ?');">
                                    Valider suppression
                                </a>
                            <?php endif; ?>
                        <?php else: ?>
                            <em>(vous)</em>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
