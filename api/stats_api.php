<?php
/**
 * =====================================================================
 * Fichier : api/stats_api.php
 * Rôle    : Endpoint AJAX retournant des statistiques au format JSON
 * =====================================================================
 * Appelé par le JavaScript du tableau de bord (app.js) pour alimenter
 * les graphiques Chart.js.
 *
 * Deux types de données :
 *   ?type=categories  -> dépenses du mois courant par catégorie
 *   ?type=evolution   -> total dépenses des 6 derniers mois
 * =====================================================================
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

// On définit le header AVANT toute sortie
header('Content-Type: application/json; charset=utf-8');

// Sécurité : il faut être connecté pour appeler l'API
if (!estConnecte()) {
    http_response_code(401);
    echo json_encode(['erreur' => 'Non authentifié']);
    exit;
}

$user = utilisateurCourant();
$uid  = $user['id'];
$pdo  = getPDO();
$type = $_GET['type'] ?? 'categories';

try {
    if ($type === 'categories') {
        // ========= Répartition des dépenses du mois par catégorie =========
        $stmt = $pdo->prepare("
            SELECT c.nom AS label, c.couleur AS couleur, SUM(t.montant) AS valeur
            FROM transactions t
            JOIN categories c ON c.id = t.categorie_id
            WHERE t.utilisateur_id = ?
              AND t.type = 'depense'
              AND YEAR(t.date_transaction)  = YEAR(CURDATE())
              AND MONTH(t.date_transaction) = MONTH(CURDATE())
            GROUP BY c.id
            ORDER BY valeur DESC
        ");
        $stmt->execute([$uid]);
        $lignes = $stmt->fetchAll();

        // Construction d'une structure prête à être consommée par Chart.js
        $reponse = [
            'labels'   => array_column($lignes, 'label'),
            'couleurs' => array_column($lignes, 'couleur'),
            'valeurs'  => array_map(fn($l) => (float)$l['valeur'], $lignes),
        ];

        echo json_encode($reponse);
        exit;
    }

    if ($type === 'evolution') {
        // ========= Total dépenses sur les 6 derniers mois =========
        // On utilise DATE_FORMAT pour grouper par "année-mois"
        $stmt = $pdo->prepare("
            SELECT DATE_FORMAT(date_transaction, '%Y-%m') AS mois,
                   SUM(montant) AS total
            FROM transactions
            WHERE utilisateur_id = ?
              AND type = 'depense'
              AND date_transaction >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY mois
            ORDER BY mois ASC
        ");
        $stmt->execute([$uid]);
        $lignes = $stmt->fetchAll();

        echo json_encode([
            'labels'  => array_column($lignes, 'mois'),
            'valeurs' => array_map(fn($l) => (float)$l['total'], $lignes),
        ]);
        exit;
    }

    // Type inconnu
    http_response_code(400);
    echo json_encode(['erreur' => 'Type inconnu']);

} catch (Throwable $e) {
    // En cas d'erreur serveur : on retourne 500 sans exposer le détail
    http_response_code(500);
    echo json_encode(['erreur' => 'Erreur interne']);
}
