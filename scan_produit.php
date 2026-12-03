<?php
define('IS_JSON_ENDPOINT', true);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'found'   => false,
        'message' => 'Méthode non autorisée.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);
if (json_last_error() !== JSON_ERROR_NONE || !is_array($input)) {
    http_response_code(400);
    echo json_encode([
        'found'   => false,
        'message' => 'Données JSON invalides.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$code = trim((string) ($input['code_barres'] ?? ''));
if ($code === '') {
    echo json_encode(['found' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare(
        'SELECT id, code_barres, nom, prix_vente, prix_achat_actuel, quantite_stock
         FROM produits
         WHERE code_barres = :code
         LIMIT 1'
    );
    $stmt->execute([':code' => $code]);
    $produit = $stmt->fetch();

    if (!$produit) {
        echo json_encode(['found' => false], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'found'   => true,
        'produit' => [
            'id'                => (int) $produit['id'],
            'code_barres'       => $produit['code_barres'],
            'nom'               => $produit['nom'],
            'prix_vente'        => round((float) $produit['prix_vente'], 2),
            'prix_achat_actuel' => round((float) $produit['prix_achat_actuel'], 2),
            'quantite_stock'    => round((float) $produit['quantite_stock'], 2),
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('Erreur scan_produit : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'found'   => false,
        'message' => 'Erreur base de données.',
    ], JSON_UNESCAPED_UNICODE);
}