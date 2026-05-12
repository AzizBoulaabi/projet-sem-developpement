<?php
/**
 * =====================================================================
 * Fichier : public/budgets.php
 * Rôle    : Création et consultation des budgets
 * =====================================================================
 * Un budget peut être :
 *   - individuel : visible uniquement par son propriétaire
 *   - partagé    : plusieurs utilisateurs peuvent y enregistrer des
 *                  transactions et le consulter
 *
 * Cette page :
 *   1. Affiche le formulaire de création
 *   2. Liste les budgets accessibles à l'utilisateur courant
 *   3. Permet d'inviter un membre sur un budget partagé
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
// CRÉATION d'un nouveau budget
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'creer') {

    if (!verifierCsrf($_POST['csrf_token'] ?? null)) {
        flash('erreur', "Jeton CSRF invalide.");
    } else {
        $nom         = nettoyer($_POST['nom'] ?? '');
        $type        = $_POST['type'] ?? 'individuel';
        $plafond     = (float)($_POST['plafond_global'] ?? 0);
        $periode     = $_POST['periode'] ?? 'mensuel';
        $dateDebut   = $_POST['date_debut'] ?? date('Y-m-01');
        $dateFin     = $_POST['date_fin']   ?? date('Y-m-t');
        $seuilAlerte = (int)($_POST['seuil_alerte'] ?? 80);

        // Validation
        $err = [];
        if ($nom === '')          $err[] = "Le nom est obligatoire.";
        if ($plafond <= 0)        $err[] = "Le plafond doit être positif.";
        if ($dateFin < $dateDebut) $err[] = "La date de fin doit être postérieure à la date de début.";

        if (empty($err)) {
            $stmt = $pdo->prepare("
                INSERT INTO budgets
                    (nom, type, plafond_global, periode, date_debut,
                     date_fin, seuil_alerte, proprietaire_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $nom, $type, $plafond, $periode,
                $dateDebut, $dateFin, $seuilAlerte, $uid
            ]);

            $budgetId = (int)$pdo->lastInsertId();

            // Si budget partagé, le propriétaire est automatiquement membre éditeur
            if ($type === 'partage') {
                $pdo->prepare("
                    INSERT INTO budget_membres (budget_id, utilisateur_id, role_membre)
                    VALUES (?, ?, 'editeur')
                ")->execute([$budgetId, $uid]);
            }

            flash('succes', "Budget créé.");
            header('Location: budgets.php');
            exit;
        } else {
            foreach ($err as $e) flash('erreur', $e);
        }
    }
}

// ---------------------------------------------------------------------
// AJOUT D'UN MEMBRE sur un budget partagé
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ajouter_membre') {

    if (!verifierCsrf($_POST['csrf_token'] ?? null)) {
        flash('erreur', "Jeton CSRF invalide.");
    } else {
        $budgetId    = (int)$_POST['budget_id'];
        $emailMembre = nettoyer($_POST['email_membre'] ?? '');

        // Vérifie que l'utilisateur courant est propriétaire de ce budget
        $check = $pdo->prepare("SELECT id, type FROM budgets WHERE id = ? AND proprietaire_id = ?");
        $check->execute([$budgetId, $uid]);
        $budget = $check->fetch();

        if (!$budget) {
            flash('erreur', "Budget introuvable ou accès refusé.");
        } elseif ($budget['type'] !== 'partage') {
            flash('erreur', "Ce budget n'est pas partagé.");
        } else {
            // Cherche l'utilisateur par son email
            $u = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
            $u->execute([$emailMembre]);
            $cible = $u->fetch();

            if (!$cible) {
                flash('erreur', "Aucun utilisateur trouvé avec cet email.");
            } else {
                // Insertion idempotente : INSERT IGNORE => pas d'erreur si déjà membre
                $pdo->prepare("
                    INSERT IGNORE INTO budget_membres (budget_id, utilisateur_id, role_membre)
                    VALUES (?, ?, 'editeur')
                ")->execute([$budgetId, $cible['id']]);

                flash('succes', "Membre ajouté.");
            }
        }
        header('Location: budgets.php');
        exit;
    }
}

// ---------------------------------------------------------------------
// LISTE des budgets accessibles
// ---------------------------------------------------------------------
$stmt = $pdo->prepare("
    SELECT DISTINCT b.*,
        (b.proprietaire_id = :uid) AS est_proprietaire
    FROM budgets b
    LEFT JOIN budget_membres m ON m.budget_id = b.id
    WHERE b.proprietaire_id = :uid OR m.utilisateur_id = :uid
    ORDER BY b.date_debut DESC
");
$stmt->execute([':uid' => $uid]);
$budgets = $stmt->fetchAll();

$titrePage = 'Budgets';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-titre">Mes budgets</h1>

<!-- ===== Création d'un budget ===== -->
<section class="bloc">
    <h2>Créer un nouveau budget</h2>
    <form method="POST" class="formulaire-grille">
        <input type="hidden" name="csrf_token" value="<?= h(genererCsrf()) ?>">
        <input type="hidden" name="action" value="creer">

        <div class="champ">
            <label for="nom">Nom du budget</label>
            <input type="text" id="nom" name="nom" required maxlength="100"
                   placeholder="Ex : Budget courses de mai">
        </div>

        <div class="champ">
            <label for="type">Type</label>
            <select id="type" name="type">
                <option value="individuel">Individuel</option>
                <option value="partage">Partagé</option>
            </select>
        </div>

        <div class="champ">
            <label for="plafond_global">Plafond global (€)</label>
            <input type="number" id="plafond_global" name="plafond_global"
                   step="0.01" min="0.01" required>
        </div>

        <div class="champ">
            <label for="periode">Période</label>
            <select id="periode" name="periode">
                <option value="mensuel">Mensuel</option>
                <option value="hebdomadaire">Hebdomadaire</option>
                <option value="personnalise">Personnalisé</option>
            </select>
        </div>

        <div class="champ">
            <label for="date_debut">Date de début</label>
            <input type="date" id="date_debut" name="date_debut"
                   value="<?= h(date('Y-m-01')) ?>" required>
        </div>

        <div class="champ">
            <label for="date_fin">Date de fin</label>
            <input type="date" id="date_fin" name="date_fin"
                   value="<?= h(date('Y-m-t')) ?>" required>
        </div>

        <div class="champ">
            <label for="seuil_alerte">Seuil d'alerte (%)</label>
            <input type="number" id="seuil_alerte" name="seuil_alerte"
                   value="80" min="50" max="100">
        </div>

        <div class="champ champ-large">
            <button type="submit" class="btn btn-primary">Créer le budget</button>
        </div>
    </form>
</section>

<!-- ===== Liste des budgets ===== -->
<section class="bloc">
    <h2>Liste des budgets</h2>

    <?php if (empty($budgets)): ?>
        <p class="vide">Aucun budget pour le moment.</p>
    <?php endif; ?>

    <?php foreach ($budgets as $b): ?>
        <?php
        // Calcul de la consommation
        $req = $pdo->prepare("
            SELECT COALESCE(SUM(montant),0) FROM transactions
            WHERE budget_id = ? AND type = 'depense'
        ");
        $req->execute([$b['id']]);
        $depense = (float)$req->fetchColumn();
        $etat = calculerEtatBudget($depense, (float)$b['plafond_global'], (int)$b['seuil_alerte']);
        ?>
        <div class="card-budget">
            <div class="card-header">
                <h3><?= h($b['nom']) ?>
                    <small>(<?= h($b['type']) ?> · <?= h($b['periode']) ?>)</small>
                </h3>
                <span class="badge <?= h($etat['classe']) ?>"><?= h($etat['message']) ?></span>
            </div>

            <p>
                Du <?= h(formaterDate($b['date_debut'])) ?>
                au <?= h(formaterDate($b['date_fin'])) ?>
            </p>

            <div class="budget-progress">
                <div class="barre" style="width: <?= h(min(100,$etat['pourcentage'])) ?>%"></div>
            </div>
            <p>
                <?= h(formaterMontant($depense)) ?>
                / <?= h(formaterMontant((float)$b['plafond_global'])) ?>
                (<?= h(number_format($etat['pourcentage'],1,',',' ')) ?> %)
            </p>

            <!-- Si propriétaire ET budget partagé : peut ajouter des membres -->
            <?php if ($b['est_proprietaire'] && $b['type'] === 'partage'): ?>
                <details>
                    <summary>Ajouter un membre</summary>
                    <form method="POST" class="formulaire-inline">
                        <input type="hidden" name="csrf_token" value="<?= h(genererCsrf()) ?>">
                        <input type="hidden" name="action" value="ajouter_membre">
                        <input type="hidden" name="budget_id" value="<?= (int)$b['id'] ?>">
                        <input type="email" name="email_membre"
                               placeholder="email@exemple.com" required>
                        <button type="submit" class="btn btn-secondary">Inviter</button>
                    </form>
                </details>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
