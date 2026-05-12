<?php
/**
 * =====================================================================
 * Fichier : config/database.php
 * Rôle    : Établir la connexion à la base de données MySQL via PDO
 * =====================================================================
 *
 * PDO (PHP Data Objects) est utilisé car :
 *   - Il supporte les requêtes préparées (protection contre l'injection SQL)
 *   - Il est compatible avec plusieurs SGBD (MySQL, Oracle…)
 *   - Il gère bien les exceptions
 *
 * La connexion est encapsulée dans une fonction "getPDO()" pour être
 * facilement réutilisable depuis n'importe quel fichier.
 * =====================================================================
 */

// --- Paramètres de connexion (à adapter selon votre environnement) ---
define('DB_HOST',    'localhost');     // serveur MySQL
define('DB_NAME',    'budget_db');     // nom de la base créée par schema.sql
define('DB_USER',    'root');          // utilisateur MySQL
define('DB_PASS',    '');              // mot de passe MySQL (vide par défaut sur XAMPP)
define('DB_CHARSET', 'utf8mb4');       // encodage (supporte les accents/emojis)

/**
 * Retourne une instance unique de PDO (pattern Singleton léger).
 *
 * @return PDO L'objet de connexion à la base
 */
function getPDO(): PDO
{
    // Variable statique : conservée entre les appels successifs de la fonction
    static $pdo = null;

    // Si la connexion n'a pas encore été créée, on la crée
    if ($pdo === null) {
        // Le DSN (Data Source Name) décrit comment se connecter
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

        // Options PDO :
        //   - ERRMODE_EXCEPTION    : on lève des exceptions en cas d'erreur SQL
        //   - FETCH_ASSOC          : les SELECT renvoient des tableaux associatifs
        //   - EMULATE_PREPARES = 0 : utilise les vraies prepared statements MySQL
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // En production, on ne montre PAS le message d'erreur brut à l'utilisateur
            // (cela pourrait révéler des informations sensibles).
            die("Erreur de connexion à la base de données. Vérifiez vos paramètres.");
        }
    }

    return $pdo;
}
