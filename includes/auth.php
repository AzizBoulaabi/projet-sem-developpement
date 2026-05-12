<?php
/**
 * =====================================================================
 * Fichier : includes/auth.php
 * Rôle    : Gestion de l'authentification et du contrôle d'accès (RBAC)
 * =====================================================================
 * Fournit les fonctions :
 *   - estConnecte()        : l'utilisateur a-t-il une session active ?
 *   - exigerConnexion()    : redirige vers la page de login si non connecté
 *   - exigerAdmin()        : redirige si l'utilisateur n'est pas admin
 *   - utilisateurCourant() : retourne les infos de l'utilisateur connecté
 *   - genererCsrf()        : génère un jeton anti-CSRF pour les formulaires
 *   - verifierCsrf()       : valide le jeton CSRF soumis
 * =====================================================================
 */

// Démarre la session PHP si ce n'est pas déjà fait
// (session_status() évite l'erreur "session already started")
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Vérifie si un utilisateur est actuellement connecté.
 * La connexion est matérialisée par la présence d'un id en session.
 */
function estConnecte(): bool
{
    return isset($_SESSION['user_id']);
}

/**
 * Bloque l'accès à une page si l'utilisateur n'est pas connecté.
 * Utilisée en haut de chaque page protégée.
 */
function exigerConnexion(): void
{
    if (!estConnecte()) {
        // Redirige vers la page de connexion
        header('Location: login.php');
        exit; // important : on stoppe le script pour ne pas exécuter la suite
    }
}

/**
 * Bloque l'accès à une page si l'utilisateur n'est pas administrateur.
 */
function exigerAdmin(): void
{
    exigerConnexion();
    if (($_SESSION['role'] ?? 'user') !== 'admin') {
        // Pas admin : on renvoie sur le tableau de bord avec un message
        header('Location: dashboard.php?erreur=acces_refuse');
        exit;
    }
}

/**
 * Retourne les informations de l'utilisateur courant (session).
 *
 * @return array{id:int, nom:string, prenom:string, email:string, role:string}|null
 */
function utilisateurCourant(): ?array
{
    if (!estConnecte()) {
        return null;
    }
    return [
        'id'     => $_SESSION['user_id'],
        'nom'    => $_SESSION['nom']    ?? '',
        'prenom' => $_SESSION['prenom'] ?? '',
        'email'  => $_SESSION['email']  ?? '',
        'role'   => $_SESSION['role']   ?? 'user',
    ];
}

/**
 * Génère (ou récupère) un jeton CSRF unique par session.
 * Le jeton est inséré dans les formulaires en champ caché.
 * Il sera comparé lors de la soumission pour vérifier que la
 * requête provient bien de notre site (et pas d'un site malveillant).
 */
function genererCsrf(): string
{
    if (empty($_SESSION['csrf_token'])) {
        // 32 octets aléatoires => 64 caractères hexa (très difficile à deviner)
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Vérifie le jeton CSRF soumis avec un formulaire.
 * hash_equals évite les attaques par timing.
 */
function verifierCsrf(?string $tokenSoumis): bool
{
    return !empty($tokenSoumis)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $tokenSoumis);
}
