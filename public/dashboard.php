<?php
/**
 * =====================================================================
 * Fichier : public/dashboard.php
 * Rôle    : Tableau de bord principal
 * =====================================================================
 * Affiche :
 *   - Indicateurs clés : total revenus, total dépenses, solde, % consommé
 *   - Répartition des dépenses par catégorie (camembert)
 *   - Évolution des dépenses dans le temps (courbe)
 *   - État des budgets de l'utilisateur (alerte si dépassement)
 * =====================================================================
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

exigerConnexion(); // page protégée

$user = utilisateurCourant();
$pdo  = getPDO();
$uid  = $user['id'];

// ---------------------------------------------------------------------
// 1. Indicateurs globaux (revenus, dépenses, solde) sur le mois courant
// ---------------------------------------------------------------------
// On cumule les transactions de l'utilisateur ce mois-ci
$stmt = $pdo->prepare("
    SELECT type, SUM(montant) AS total
    FROM transactions
    WHERE utilisateur_id = ?
      AND YEAR(date_transaction)  = YEAR(CURDATE())
      AND MONTH(date_transaction) = MONTH(CURDATE())
    GROUP BY type
");
$stmt->execute([$uid]);

$totalRevenus  = 0.0;
$totalDepenses = 0.0;
foreach ($stmt->fetchAll() as $ligne) {
    if ($ligne['type'] === 'revenu')   $totalRevenus  = (float)$ligne['total'];
    if ($ligne['type'] === 'depense')  $totalDepenses = (float)$ligne['total'];
}
$solde = $totalRevenus - $totalDepenses;

// ---------------------------------------------------------------------
// 2. Budgets actifs de l'utilisateur (ses budgets + ceux où il est membre)
// ---------------------------------------------------------------------
$stmt = $pdo->prepare("
    SELECT DISTINCT b.*
    FROM budgets b
    LEFT JOIN budget_membres m ON m.budget_id = b.id
    WHERE (b.proprietaire_id = :uid OR m.utilisateur_id = :uid)
      AND CURDATE() BETWEEN b.date_debut AND b.date_fin
    ORDER BY b.date_debut DESC
");
$stmt->execute([':uid' => $uid]);
$budgets = $stmt->fetchAll();

// Pour chaque budget, on calcule la consommation actuelle
$etatsBudgets = [];
foreach ($budgets as $b) {
    $req = $pdo->prepare("
        SELECT COALESCE(SUM(montant), 0) AS depense
        FROM transactions
        WHERE budget_id = ? AND type = 'depense'
          AND date_transaction BETWEEN ? AND ?
    ");
    $req->execute([$b['id'], $b['date_debut'], $b['date_fin']]);
    $depense = (float)$req->fetchColumn();

    $etatsBudgets[] = [
        'budget'  => $b,
        'depense' => $depense,
        'etat'    => calculerEtatBudget($depense, (float)$b['plafond_global'], (int)$b['seuil_alerte'])
    ];
}

$titrePage = 'Tableau de bord';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-titre">Tableau de bord</h1>
<p class="page-sous-titre">Vue d'ensemble du mois en cours</p>

<!-- ====== Cartes d'indicateurs clés ====== -->
<section class="kpi-grid">
    <div class="kpi-card kpi-revenus">
        <div class="kpi-label">Revenus du mois</div>
        <div class="kpi-valeur"><?= h(formaterMontant($totalRevenus)) ?></div>
    </div>
    <div class="kpi-card kpi-depenses">
        <div class="kpi-label">Dépenses du mois</div>
        <div class="kpi-valeur"><?= h(formaterMontant($totalDepenses)) ?></div>
    </div>
    <div class="kpi-card kpi-solde">
        <div class="kpi-label">Solde</div>
        <div class="kpi-valeur <?= $solde >= 0 ? 'positif' : 'negatif' ?>">
            <?= h(formaterMontant($solde)) ?>
        </div>
    </div>
    <div class="kpi-card kpi-epargne">
        <div class="kpi-label">Taux d'épargne</div>
        <div class="kpi-valeur">
            <?php
            // Taux d'épargne = (revenus - dépenses) / revenus * 100
            $taux = $totalRevenus > 0 ? ($solde / $totalRevenus) * 100 : 0;
            echo h(number_format($taux, 1, ',', ' ')) . ' %';
            ?>
        </div>
    </div>
</section>

<!-- ====== Graphiques ====== -->
<section class="graphiques">
    <div class="graphique-card">
        <h2>Dépenses par catégorie</h2>
        <!-- Le canvas est rempli par Chart.js via app.js (appel AJAX à stats_api.php) -->
        <canvas id="chart-categories"></canvas>
    </div>

    <div class="graphique-card">
        <h2>Évolution sur 6 mois</h2>
        <canvas id="chart-evolution"></canvas>
    </div>
</section>

<!-- ====== État des budgets ====== -->
<section class="budgets-etat">
    <h2>Mes budgets actifs</h2>

    <?php if (empty($etatsBudgets)): ?>
        <p class="vide">Aucun budget actif. <a href="budgets.php">Créer un budget</a></p>
    <?php else: ?>
        <?php foreach ($etatsBudgets as $e):
            $b   = $e['budget'];
            $eta = $e['etat'];
            $pct = min(100, $eta['pourcentage']); // pour la barre, on plafonne à 100%
        ?>
            <div class="budget-item">
                <div class="budget-header">
                    <span class="budget-nom"><?= h($b['nom']) ?></span>
                    <span class="badge <?= h($eta['classe']) ?>"><?= h($eta['message']) ?></span>
                </div>
                <div class="budget-progress">
                    <!-- Barre de progression : largeur = % consommé -->
                    <div class="barre" style="width: <?= h($pct) ?>%"></div>
                </div>
                <div class="budget-info">
                    <?= h(formaterMontant($e['depense'])) ?>
                    sur
                    <?= h(formaterMontant((float)$b['plafond_global'])) ?>
                    (<?= h(number_format($eta['pourcentage'], 1, ',', ' ')) ?>%)
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<!-- Données injectées pour le JS (id utilisateur pour les requêtes AJAX) -->
<script>
    // Variable globale lue par app.js
    window.APP_USER_ID = <?= (int)$uid ?>;
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
