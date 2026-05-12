<?php
/**
 * =====================================================================
 * Fichier : public/transactions.php
 * Rôle    : Gestion CRUD des transactions (revenus & dépenses)
 * =====================================================================
 * Cette page gère 3 actions :
 *   - ajouter une transaction
 *   - supprimer une transaction
 *   - lister + filtrer les transactions
 * (La modification se fait par une page séparée non incluse ici pour
 *  rester concis, mais le même principe s'applique.)
 * =====================================================================
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

exigerConnexion();
$user = utilisateurCourant();
$pdo  = getPDO();
$uid  = $user['id'];

// ---------------------------------------------------------------------
// ACTION : ajout d'une nouvelle transaction
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ajouter') {

    if (!verifierCsrf($_POST['csrf_token'] ?? null)) {
        flash('erreur', "Jeton CSRF invalide.");
    } else {
        // Récupération des champs du formulaire
        $type        = $_POST['type']         ?? 'depense';
        $montant     = (float)($_POST['montant'] ?? 0);
        $description = nettoyer($_POST['description'] ?? '');
        $date        = $_POST['date_transaction'] ?? date('Y-m-d');
        $categorieId = (int)($_POST['categorie_id'] ?? 0);
        // budget_id peut être null si l'utilisateur ne rattache pas à un budget
        $budgetId    = !empty($_POST['budget_id']) ? (int)$_POST['budget_id'] : null;

        // Validation simple
        $erreurs = [];
        if (!in_array($type, ['revenu', 'depense'], true)) $erreurs[] = "Type invalide.";
        if ($montant <= 0)                                  $erreurs[] = "Le montant doit être positif.";
        if ($categorieId <= 0)                              $erreurs[] = "Catégorie obligatoire.";

        if (empty($erreurs)) {
            $stmt = $pdo->prepare(
                "INSERT INTO transactions
                    (type, montant, description, date_transaction,
                     categorie_id, utilisateur_id, budget_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $type, $montant, $description, $date,
                $categorieId, $uid, $budgetId
            ]);

            flash('succes', "Transaction ajoutée.");

            // ---- Vérification d'alerte si la transaction est rattachée à un budget ----
            if ($budgetId && $type === 'depense') {
                $req = $pdo->prepare("
                    SELECT b.plafond_global, b.seuil_alerte,
                           COALESCE(SUM(t.montant), 0) AS depense
                    FROM budgets b
                    LEFT JOIN transactions t
                           ON t.budget_id = b.id AND t.type = 'depense'
                    WHERE b.id = ?
                    GROUP BY b.id
                ");
                $req->execute([$budgetId]);
                $info = $req->fetch();
                if ($info) {
                    $etat = calculerEtatBudget(
                        (float)$info['depense'],
                        (float)$info['plafond_global'],
                        (int)$info['seuil_alerte']
                    );
                    if ($etat['statut'] === 'depasse')  flash('erreur', "⚠️ Budget dépassé !");
                    elseif ($etat['statut'] === 'proche') flash('info',   "⚠️ Vous êtes proche du plafond.");
                }
            }

            header('Location: transactions.php');
            exit;
        } else {
            foreach ($erreurs as $e) flash('erreur', $e);
        }
    }
}

// ---------------------------------------------------------------------
// ACTION : suppression d'une transaction
// ---------------------------------------------------------------------
if (($_GET['action'] ?? '') === 'supprimer' && isset($_GET['id'])) {
    $idSuppr = (int)$_GET['id'];

    // Sécurité : on supprime UNIQUEMENT si la transaction appartient à l'utilisateur
    // (ou s'il est admin)
    $stmt = $pdo->prepare(
        "DELETE FROM transactions
         WHERE id = ? AND (utilisateur_id = ? OR ? = 'admin')"
    );
    $stmt->execute([$idSuppr, $uid, $user['role']]);

    flash('succes', "Transaction supprimée.");
    header('Location: transactions.php');
    exit;
}

// ---------------------------------------------------------------------
// LISTE : on charge les transactions de l'utilisateur (filtres possibles)
// ---------------------------------------------------------------------
$filtreType = $_GET['type'] ?? 'tous';   // tous | revenu | depense

$where  = "t.utilisateur_id = ?";
$params = [$uid];
if (in_array($filtreType, ['revenu', 'depense'], true)) {
    $where .= " AND t.type = ?";
    $params[] = $filtreType;
}

$stmt = $pdo->prepare("
    SELECT t.*, c.nom AS categorie_nom, c.couleur AS categorie_couleur, b.nom AS budget_nom
    FROM transactions t
    JOIN categories c ON c.id = t.categorie_id
    LEFT JOIN budgets b ON b.id = t.budget_id
    WHERE $where
    ORDER BY t.date_transaction DESC, t.id DESC
    LIMIT 100
");
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Chargement des catégories (par défaut + perso de l'utilisateur)
$cats = $pdo->prepare(
    "SELECT * FROM categories WHERE utilisateur_id IS NULL OR utilisateur_id = ?
     ORDER BY nom"
);
$cats->execute([$uid]);
$categories = $cats->fetchAll();

// Chargement des budgets accessibles par l'utilisateur (propriétaire ou membre)
$budR = $pdo->prepare("
    SELECT DISTINCT b.id, b.nom
    FROM budgets b
    LEFT JOIN budget_membres m ON m.budget_id = b.id
    WHERE b.proprietaire_id = :uid OR m.utilisateur_id = :uid
");
$budR->execute([':uid' => $uid]);
$budgets = $budR->fetchAll();

$titrePage = 'Transactions';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-titre">Mes transactions</h1>

<!-- ===== Formulaire d'ajout ===== -->
<section class="bloc">
    <h2>Ajouter une transaction</h2>
    <form method="POST" action="transactions.php" class="formulaire-inline">
        <input type="hidden" name="csrf_token" value="<?= h(genererCsrf()) ?>">
        <input type="hidden" name="action" value="ajouter">

        <div class="champ">
            <label for="type">Type</label>
            <select id="type" name="type" required>
                <option value="depense">Dépense</option>
                <option value="revenu">Revenu</option>
            </select>
        </div>

        <div class="champ">
            <label for="montant">Montant (€)</label>
            <input type="number" id="montant" name="montant"
                   step="0.01" min="0.01" required>
        </div>

        <div class="champ">
            <label for="date_transaction">Date</label>
            <input type="date" id="date_transaction" name="date_transaction"
                   value="<?= h(date('Y-m-d')) ?>" required>
        </div>

        <div class="champ">
            <label for="categorie_id">Catégorie</label>
            <select id="categorie_id" name="categorie_id" required>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>"><?= h($c['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="champ">
            <label for="budget_id">Budget (optionnel)</label>
            <select id="budget_id" name="budget_id">
                <option value="">— Aucun —</option>
                <?php foreach ($budgets as $b): ?>
                    <option value="<?= (int)$b['id'] ?>"><?= h($b['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="champ champ-large">
            <label for="description">Description</label>
            <input type="text" id="description" name="description" maxlength="255">
        </div>

        <button type="submit" class="btn btn-primary">Ajouter</button>
    </form>
</section>

<!-- ===== Filtres ===== -->
<section class="filtres">
    <a href="?type=tous"    class="filtre <?= $filtreType==='tous'    ? 'actif':'' ?>">Tous</a>
    <a href="?type=revenu"  class="filtre <?= $filtreType==='revenu'  ? 'actif':'' ?>">Revenus</a>
    <a href="?type=depense" class="filtre <?= $filtreType==='depense' ? 'actif':'' ?>">Dépenses</a>
</section>

<!-- ===== Tableau des transactions ===== -->
<section class="bloc">
    <h2>Historique</h2>

    <?php if (empty($transactions)): ?>
        <p class="vide">Aucune transaction.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Catégorie</th>
                    <th>Description</th>
                    <th>Budget</th>
                    <th>Montant</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $t): ?>
                    <tr>
                        <td><?= h(formaterDate($t['date_transaction'])) ?></td>
                        <td>
                            <span class="badge <?= $t['type']==='revenu' ? 'badge-vert':'badge-rouge' ?>">
                                <?= h(ucfirst($t['type'])) ?>
                            </span>
                        </td>
                        <td>
                            <span class="puce" style="background: <?= h($t['categorie_couleur']) ?>"></span>
                            <?= h($t['categorie_nom']) ?>
                        </td>
                        <td><?= h($t['description']) ?></td>
                        <td><?= h($t['budget_nom'] ?? '—') ?></td>
                        <td class="<?= $t['type']==='revenu' ? 'positif':'negatif' ?>">
                            <?= $t['type']==='revenu' ? '+' : '-' ?>
                            <?= h(formaterMontant((float)$t['montant'])) ?>
                        </td>
                        <td>
                            <!-- Confirmation côté JS pour éviter les suppressions accidentelles -->
                            <a href="?action=supprimer&id=<?= (int)$t['id'] ?>"
                               class="btn-small btn-danger"
                               onclick="return confirm('Supprimer cette transaction ?');">
                                Supprimer
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
