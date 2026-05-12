<?php
/**
 * =====================================================================
 * Fichier : public/profile.php
 * Rôle    : Profil utilisateur (modification + demande de suppression)
 * =====================================================================
 * Permet à l'utilisateur :
 *   - de modifier son prénom / nom
 *   - de changer son mot de passe (avec vérification de l'ancien)
 *   - de demander la suppression de son compte (validation par admin)
 * =====================================================================
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

exigerConnexion();
$user = utilisateurCourant();
$pdo  = getPDO();
$uid  = $user['id'];

// --- Modification du profil ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'modifier_profil') {
    if (!verifierCsrf($_POST['csrf_token'] ?? null)) {
        flash('erreur', "Jeton CSRF invalide.");
    } else {
        $nom    = nettoyer($_POST['nom']    ?? '');
        $prenom = nettoyer($_POST['prenom'] ?? '');

        if ($nom === '' || $prenom === '') {
            flash('erreur', "Nom et prénom obligatoires.");
        } else {
            $pdo->prepare("UPDATE utilisateurs SET nom = ?, prenom = ? WHERE id = ?")
                ->execute([$nom, $prenom, $uid]);

            // On met à jour la session pour refléter le changement immédiatement
            $_SESSION['nom']    = $nom;
            $_SESSION['prenom'] = $prenom;

            flash('succes', "Profil mis à jour.");
        }
        header('Location: profile.php');
        exit;
    }
}

// --- Changement de mot de passe ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'changer_mdp') {
    if (!verifierCsrf($_POST['csrf_token'] ?? null)) {
        flash('erreur', "Jeton CSRF invalide.");
    } else {
        $ancien   = $_POST['ancien']   ?? '';
        $nouveau  = $_POST['nouveau']  ?? '';
        $confirm  = $_POST['confirm']  ?? '';

        // On récupère le hash actuel
        $stmt = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = ?");
        $stmt->execute([$uid]);
        $hashCourant = $stmt->fetchColumn();

        if (!password_verify($ancien, $hashCourant)) {
            flash('erreur', "Ancien mot de passe incorrect.");
        } elseif ($nouveau !== $confirm) {
            flash('erreur', "Les deux nouveaux mots de passe ne correspondent pas.");
        } elseif (($e = validerMotDePasse($nouveau)) !== null) {
            flash('erreur', $e);
        } else {
            // OK : on hashe et on enregistre
            $nouveauHash = password_hash($nouveau, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?")
                ->execute([$nouveauHash, $uid]);

            flash('succes', "Mot de passe modifié.");
        }
        header('Location: profile.php');
        exit;
    }
}

// --- Demande de suppression de compte ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'demander_suppression') {
    if (!verifierCsrf($_POST['csrf_token'] ?? null)) {
        flash('erreur', "Jeton CSRF invalide.");
    } else {
        // L'admin devra ensuite valider la suppression
        $pdo->prepare("UPDATE utilisateurs SET statut = 'suppression_demandee' WHERE id = ?")
            ->execute([$uid]);
        flash('info', "Demande de suppression envoyée. Un administrateur la validera.");
        header('Location: profile.php');
        exit;
    }
}

$titrePage = 'Mon profil';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="page-titre">Mon profil</h1>

<section class="bloc">
    <h2>Informations personnelles</h2>
    <form method="POST" class="formulaire">
        <input type="hidden" name="csrf_token" value="<?= h(genererCsrf()) ?>">
        <input type="hidden" name="action" value="modifier_profil">

        <div class="champ">
            <label for="prenom">Prénom</label>
            <input type="text" id="prenom" name="prenom"
                   value="<?= h($user['prenom']) ?>" required>
        </div>
        <div class="champ">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom"
                   value="<?= h($user['nom']) ?>" required>
        </div>
        <div class="champ">
            <label>Email (non modifiable)</label>
            <input type="email" value="<?= h($user['email']) ?>" disabled>
        </div>
        <button type="submit" class="btn btn-primary">Enregistrer</button>
    </form>
</section>

<section class="bloc">
    <h2>Changer mon mot de passe</h2>
    <form method="POST" class="formulaire">
        <input type="hidden" name="csrf_token" value="<?= h(genererCsrf()) ?>">
        <input type="hidden" name="action" value="changer_mdp">

        <div class="champ">
            <label for="ancien">Ancien mot de passe</label>
            <input type="password" id="ancien" name="ancien" required>
        </div>
        <div class="champ">
            <label for="nouveau">Nouveau mot de passe</label>
            <input type="password" id="nouveau" name="nouveau" required>
        </div>
        <div class="champ">
            <label for="confirm">Confirmer</label>
            <input type="password" id="confirm" name="confirm" required>
        </div>
        <button type="submit" class="btn btn-primary">Changer</button>
    </form>
</section>

<section class="bloc danger-zone">
    <h2>Zone dangereuse</h2>
    <form method="POST"
          onsubmit="return confirm('Êtes-vous sûr ? Cette action est irréversible.');">
        <input type="hidden" name="csrf_token" value="<?= h(genererCsrf()) ?>">
        <input type="hidden" name="action" value="demander_suppression">
        <button type="submit" class="btn btn-danger">Demander la suppression de mon compte</button>
    </form>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
