<?php
/**
 * =====================================================================
 * Fichier : includes/functions.php
 * Rôle    : Fonctions utilitaires réutilisables dans tout le projet
 * =====================================================================
 * - Nettoyage / validation des entrées utilisateur
 * - Formatage (montants, dates)
 * - Calcul d'état d'un budget (consommation, alerte, dépassement)
 * =====================================================================
 */

/**
 * Échappe une chaîne pour l'affichage HTML.
 * Protège contre les attaques XSS (Cross-Site Scripting).
 *
 * Utilisation :  echo h($_POST['nom']);
 */
function h($valeur): string
{
    return htmlspecialchars((string)$valeur, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Nettoie une entrée texte (supprime les espaces en début/fin).
 */
function nettoyer(?string $valeur): string
{
    return trim($valeur ?? '');
}

/**
 * Vérifie qu'un email est syntaxiquement valide.
 */
function estEmailValide(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Vérifie qu'un mot de passe respecte la politique minimale :
 *   - au moins 8 caractères
 *   - au moins une majuscule
 *   - au moins une minuscule
 *   - au moins un chiffre
 *
 * @return string|null Message d'erreur ou null si OK
 */
function validerMotDePasse(string $mdp): ?string
{
    if (strlen($mdp) < 8)         return "Le mot de passe doit contenir au moins 8 caractères.";
    if (!preg_match('/[A-Z]/', $mdp)) return "Le mot de passe doit contenir au moins une majuscule.";
    if (!preg_match('/[a-z]/', $mdp)) return "Le mot de passe doit contenir au moins une minuscule.";
    if (!preg_match('/\d/',    $mdp)) return "Le mot de passe doit contenir au moins un chiffre.";
    return null;
}

/**
 * Formate un montant pour l'affichage en euros (ex : 1234.5 -> "1 234,50 €").
 */
function formaterMontant(float $montant): string
{
    return number_format($montant, 2, ',', ' ') . ' €';
}

/**
 * Formate une date SQL (YYYY-MM-DD) au format français (DD/MM/YYYY).
 */
function formaterDate(string $dateSql): string
{
    if (empty($dateSql)) return '';
    return date('d/m/Y', strtotime($dateSql));
}

/**
 * Calcule l'état d'un budget (utilisé pour les alertes du tableau de bord).
 *
 * @param float $depense  Somme des dépenses effectuées
 * @param float $plafond  Plafond fixé pour le budget
 * @param int   $seuil    Seuil en % à partir duquel on alerte (ex : 80)
 *
 * @return array{
 *     pourcentage: float,
 *     statut: string,
 *     classe: string,
 *     message: string
 * }
 */
function calculerEtatBudget(float $depense, float $plafond, int $seuil = 80): array
{
    // Si pas de plafond défini, on évite la division par zéro
    if ($plafond <= 0) {
        return [
            'pourcentage' => 0,
            'statut'      => 'inconnu',
            'classe'      => 'badge-gris',
            'message'     => 'Aucun plafond défini'
        ];
    }

    $pourcentage = ($depense / $plafond) * 100;

    // Trois états possibles :
    if ($pourcentage >= 100) {
        return [
            'pourcentage' => $pourcentage,
            'statut'      => 'depasse',
            'classe'      => 'badge-rouge',
            'message'     => 'Budget dépassé !'
        ];
    }
    if ($pourcentage >= $seuil) {
        return [
            'pourcentage' => $pourcentage,
            'statut'      => 'proche',
            'classe'      => 'badge-orange',
            'message'     => 'Attention : proche de la limite'
        ];
    }
    return [
        'pourcentage' => $pourcentage,
        'statut'      => 'maitrise',
        'classe'      => 'badge-vert',
        'message'     => 'Budget maîtrisé'
    ];
}

/**
 * Stocke un message flash en session (affiché une seule fois sur la page suivante).
 * Utile pour confirmer une action (ex : "Transaction ajoutée").
 */
function flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Récupère et VIDE les messages flash. À appeler dans le header pour les afficher.
 */
function recupererFlash(): array
{
    if (session_status() === PHP_SESSION_NONE) session_start();
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}
