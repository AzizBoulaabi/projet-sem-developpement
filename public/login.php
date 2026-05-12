<?php
/**
 * =====================================================================
 * Fichier : public/login.php
 * Rôle    : Authentification de l'utilisateur
 * =====================================================================
 * Flux :
 *   1. Affiche un formulaire (email + mot de passe)
 *   2. Sur soumission :
 *      - vérifie le jeton CSRF
 *      - cherche l'utilisateur par email
 *      - utilise password_verify() pour comparer le mot de passe
 *        au hash stocké (jamais en clair)
 *      - vérifie que le compte n'est pas suspendu
 *      - en cas de succès, démarre la session et redirige
 * =====================================================================
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

// Déjà connecté ? on saute directement au dashboard
if (estConnecte()) {
    header('Location: dashboard.php');
    exit;
}

$erreur = null;
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Vérification du jeton CSRF
    if (!verifierCsrf($_POST['csrf_token'] ?? null)) {
        $erreur = "Jeton de sécurité invalide.";
    } else {
        $email      = nettoyer($_POST['email']        ?? '');
        $motDePasse = $_POST['mot_de_passe'] ?? '';

        if ($email === '' || $motDePasse === '') {
            $erreur = "Veuillez remplir tous les champs.";
        } else {
            $pdo = getPDO();

            // Requête préparée -> safe contre l'injection SQL
            $stmt = $pdo->prepare(
                "SELECT id, nom, prenom, email, mot_de_passe, role, statut
                 FROM utilisateurs WHERE email = ?"
            );
            $stmt->execute([$email]);
            $utilisateur = $stmt->fetch();

            // Message d'erreur volontairement GÉNÉRIQUE :
            // on ne dit pas si c'est l'email ou le mdp qui est mauvais
            // (sinon on aide les attaquants à trouver des emails valides)
            if (!$utilisateur || !password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
                $erreur = "Email ou mot de passe incorrect.";
            } elseif ($utilisateur['statut'] === 'suspendu') {
                $erreur = "Votre compte a été suspendu. Contactez un administrateur.";
            } elseif ($utilisateur['statut'] === 'en_attente') {
                $erreur = "Votre compte est en attente de validation par un administrateur.";
            } else {
                // ✅ Connexion réussie

                // Régénère l'ID de session pour éviter le "session fixation"
                session_regenerate_id(true);

                // On stocke les infos utiles en session
                $_SESSION['user_id'] = (int)$utilisateur['id'];
                $_SESSION['nom']     = $utilisateur['nom'];
                $_SESSION['prenom']  = $utilisateur['prenom'];
                $_SESSION['email']   = $utilisateur['email'];
                $_SESSION['role']    = $utilisateur['role'];

                flash('succes', "Bienvenue, " . $utilisateur['prenom'] . " !");
                header('Location: dashboard.php');
                exit;
            }
        }
    }
}

$titrePage = 'Connexion';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="auth-card">
    <h1>Connexion</h1>

    <?php if ($erreur): ?>
        <div class="alerte alerte-erreur"><?= h($erreur) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" class="formulaire">
        <input type="hidden" name="csrf_token" value="<?= h(genererCsrf()) ?>">

        <div class="champ">
            <label for="email">Email</label>
            <input type="email" id="email" name="email"
                   value="<?= h($email) ?>" required autofocus>
        </div>

        <div class="champ">
            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" required>
        </div>

        <button type="submit" class="btn btn-primary btn-bloc">Se connecter</button>
    </form>

    <p class="lien-auth">
        Pas encore de compte ? <a href="register.php">S'inscrire</a>
    </p>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
