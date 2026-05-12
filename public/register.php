<?php
/**
 * =====================================================================
 * Fichier : public/register.php
 * Rôle    : Inscription d'un nouvel utilisateur
 * =====================================================================
 * Flux :
 *   1. Affiche un formulaire (nom, prénom, email, mot de passe)
 *   2. Sur soumission (POST) :
 *      - vérifie le jeton CSRF
 *      - valide les champs (présence, format email, force du mdp)
 *      - vérifie que l'email n'existe pas déjà
 *      - hache le mot de passe
 *      - insère l'utilisateur en base
 *      - redirige vers la page de connexion
 * =====================================================================
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';

// Si déjà connecté -> on évite que la personne s'inscrive de nouveau
if (estConnecte()) {
    header('Location: dashboard.php');
    exit;
}

$erreurs = [];   // liste des erreurs de validation
$valeurs = [     // valeurs saisies (pour les ré-afficher en cas d'erreur)
    'nom' => '', 'prenom' => '', 'email' => ''
];

// --- Traitement du formulaire (méthode POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Protection CSRF
    if (!verifierCsrf($_POST['csrf_token'] ?? null)) {
        $erreurs[] = "Jeton de sécurité invalide. Veuillez réessayer.";
    } else {
        // 2. Récupération + nettoyage des champs
        $valeurs['nom']     = nettoyer($_POST['nom']     ?? '');
        $valeurs['prenom']  = nettoyer($_POST['prenom']  ?? '');
        $valeurs['email']   = nettoyer($_POST['email']   ?? '');
        $motDePasse         = $_POST['mot_de_passe']     ?? '';
        $confirmation       = $_POST['confirmation']     ?? '';

        // 3. Validation des champs
        if ($valeurs['nom']    === '') $erreurs[] = "Le nom est obligatoire.";
        if ($valeurs['prenom'] === '') $erreurs[] = "Le prénom est obligatoire.";

        if (!estEmailValide($valeurs['email'])) {
            $erreurs[] = "Email invalide.";
        }

        $erreurMdp = validerMotDePasse($motDePasse);
        if ($erreurMdp !== null) {
            $erreurs[] = $erreurMdp;
        }

        if ($motDePasse !== $confirmation) {
            $erreurs[] = "Les mots de passe ne correspondent pas.";
        }

        // 4. Vérification de l'unicité de l'email (si pas d'erreur précédente)
        if (empty($erreurs)) {
            $pdo = getPDO();

            // Requête préparée -> protection contre l'injection SQL
            $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
            $stmt->execute([$valeurs['email']]);

            if ($stmt->fetch()) {
                $erreurs[] = "Cet email est déjà utilisé.";
            }
        }

        // 5. Si toujours pas d'erreur, on enregistre le nouvel utilisateur
        if (empty($erreurs)) {
            // Hachage du mot de passe avec bcrypt (algorithme robuste).
            // password_hash gère automatiquement le sel (salt).
            $hash = password_hash($motDePasse, PASSWORD_BCRYPT);

            $stmt = $pdo->prepare(
                "INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, statut)
                 VALUES (?, ?, ?, ?, 'user', 'actif')"
            );
            $stmt->execute([
                $valeurs['nom'],
                $valeurs['prenom'],
                $valeurs['email'],
                $hash
            ]);

            // Message de confirmation puis redirection vers la connexion
            flash('succes', "Compte créé avec succès. Vous pouvez vous connecter.");
            header('Location: login.php');
            exit;
        }
    }
}

$titrePage = 'Inscription';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="auth-card">
    <h1>Créer un compte</h1>

    <!-- Affichage des erreurs -->
    <?php if (!empty($erreurs)): ?>
        <div class="alerte alerte-erreur">
            <ul>
                <?php foreach ($erreurs as $err): ?>
                    <li><?= h($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Formulaire d'inscription -->
    <form method="POST" action="register.php" class="formulaire">
        <!-- Jeton CSRF anti-falsification de requête -->
        <input type="hidden" name="csrf_token" value="<?= h(genererCsrf()) ?>">

        <div class="champ">
            <label for="prenom">Prénom</label>
            <input type="text" id="prenom" name="prenom"
                   value="<?= h($valeurs['prenom']) ?>" required maxlength="50">
        </div>

        <div class="champ">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom"
                   value="<?= h($valeurs['nom']) ?>" required maxlength="50">
        </div>

        <div class="champ">
            <label for="email">Email</label>
            <input type="email" id="email" name="email"
                   value="<?= h($valeurs['email']) ?>" required maxlength="120">
        </div>

        <div class="champ">
            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe"
                   required minlength="8">
            <small>Au moins 8 caractères, avec majuscule, minuscule et chiffre.</small>
        </div>

        <div class="champ">
            <label for="confirmation">Confirmer le mot de passe</label>
            <input type="password" id="confirmation" name="confirmation" required>
        </div>

        <button type="submit" class="btn btn-primary btn-bloc">S'inscrire</button>
    </form>

    <p class="lien-auth">
        Déjà un compte ? <a href="login.php">Se connecter</a>
    </p>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
