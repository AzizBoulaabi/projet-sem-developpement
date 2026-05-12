<?php
/**
 * =====================================================================
 * Fichier : public/logout.php
 * Rôle    : Déconnexion de l'utilisateur
 * =====================================================================
 * Détruit la session courante de manière sécurisée et redirige vers
 * la page d'accueil.
 * =====================================================================
 */

require_once __DIR__ . '/../includes/auth.php';

// Vide TOUTES les variables de session
$_SESSION = [];

// Supprime le cookie de session côté client si présent
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000, // date dans le passé => suppression
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

// Détruit définitivement la session côté serveur
session_destroy();

// Redirection vers la page d'accueil
header('Location: index.php');
exit;
