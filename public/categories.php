<?php
/**
 * =====================================================================
 * Fichier : public/categories.php
 * Rôle    : Gestion des catégories de transactions
 * =====================================================================
 * Un utilisateur peut :
 *   - voir les catégories par défaut (système, utilisateur_id = NULL)
 *   - créer ses propres catégories personnalisées
 *   - supprimer SES catégories (jamais celles du système)
 * =====================================================================
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

exigerConnexion();
$user = utilisateurCourant();
$pdo  = getPDO();
$uid  = $user['id'];

// --- AJOUT d'une catégorie personnalisée ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ajouter') {
    if (!verifierCsrf($_POST['csrf_token'] ?? null)) {
        flash('erreur', "Jeton CSRF invalide.");
    } else {
        $nom     = nettoyer($_POST['nom']     ?? '');
        $couleur = $_POST['couleur'] ?? '#3498db';

        // Validation de la couleur : doit être un code hexa #RRGGBB
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $couleur)) $couleur = '#3498db';

        if ($nom === '') {
            flash('erreur', "Le nom est obligatoire.");
        } else {
            $stmt = $pdo->prepare(
                "INSERT INTO categories (nom, couleur, utilisateur_id) VALUES (?, ?, ?)"
            );
            $stmt->execute([$nom, $couleur, $uid]);
            flash('succes', "Catégorie ajoutée.");
        }
        header('Location: categories.php');
        exit;
    }
}

// --- SUPPRESSION d'une catégorie personnalisée ---
if (($_GET['action'] ?? '') === 'supprimer' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    // On ne peut supprimer QUE ses propres catégories (pas celles du système)
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ? AND utilisateur_id = ?");
    $stmt->execute([$id, $uid]);
    flash('succes', "Catégorie supprimée.");
    header('Location: categories.php');
    exit;
}

// --- LECTURE : catégories du système + celles de l'utilisateur ---
$stmt = $pdo->prepare("
    SELECT * FROM categories
    WHERE utilisateur_id IS NULL OR utilisateur_id = ?
    ORDER BY utilisateur_id IS NULL DESC, nom
");
$stmt->execute([$uid]);
$categories = $stmt->fetchAll();

$titrePage = 'Catégories';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-titre">Mes catégories</h1>

<section class="bloc">
    <h2>Ajouter une catégorie personnalisée</h2>
    <form method="POST" class="formulaire-inline">
        <input type="hidden" name="csrf_token" value="<?= h(genererCsrf()) ?>">
        <input type="hidden" name="action" value="ajouter">

        <div class="champ">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" required maxlength="50">
        </div>
        <div class="champ">
            <label for="couleur">Couleur</label>
            <input type="color" id="couleur" name="couleur" value="#3498db">
        </div>
        <button type="submit" class="btn btn-primary">Ajouter</button>
    </form>
</section>

<section class="bloc">
    <h2>Liste des catégories</h2>
    <div class="grille-categories">
        <?php foreach ($categories as $c): ?>
            <div class="cat-card">
                <span class="puce" style="background: <?= h($c['couleur']) ?>"></span>
                <span class="cat-nom"><?= h($c['nom']) ?></span>

                <?php if ($c['utilisateur_id']): ?>
                    <a href="?action=supprimer&id=<?= (int)$c['id'] ?>"
                       class="btn-small btn-danger"
                       onclick="return confirm('Supprimer cette catégorie ?');">
                        ✕
                    </a>
                <?php else: ?>
                    <span class="badge badge-gris">par défaut</span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
