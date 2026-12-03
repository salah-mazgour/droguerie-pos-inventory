<?php
define('IS_JSON_ENDPOINT', true);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);
if (json_last_error() !== JSON_ERROR_NONE || !is_array($input)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Données JSON invalides.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$codeBarres = trim((string) ($input['code_barres'] ?? ''));
$nom = trim((string) ($input['nom'] ?? ''));
$prixAchat = isset($input['prix_achat_actuel']) && is_numeric($input['prix_achat_actuel'])
    ? round((float) $input['prix_achat_actuel'], 2)
    : -1.0;
$prixVente = isset($input['prix_vente']) && is_numeric($input['prix_vente'])
    ? round((float) $input['prix_vente'], 2)
    : -1.0;
$quantiteStock = isset($input['quantite_stock']) && is_numeric($input['quantite_stock'])
    ? round((float) $input['quantite_stock'], 2)
    : -1.0;

if ($nom === '' || $prixVente <= 0 || $prixAchat < 0 || $quantiteStock < 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Données invalides : vérifiez le nom, le prix de vente (> 0) et les quantités/prix (>= 0).',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if ($codeBarres !== '') {
        $stmtCheck = $pdo->prepare('SELECT id FROM produits WHERE code_barres = :code LIMIT 1');
        $stmtCheck->execute([':code' => $codeBarres]);
        if ($stmtCheck->fetch()) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'message' => 'Ce code-barres existe déjà dans la base de données.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } else {
        $codeBarres = null;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO produits (code_barres, nom, prix_achat_actuel, prix_vente, quantite_stock)
         VALUES (:code_barres, :nom, :prix_achat, :prix_vente, :quantite_stock)'
    );
    $stmt->execute([
        ':code_barres'   => $codeBarres,
        ':nom'           => $nom,
        ':prix_achat'    => $prixAchat,
        ':prix_vente'    => $prixVente,
        ':quantite_stock'=> $quantiteStock,
    ]);

    $id = (int) $pdo->lastInsertId();

    echo json_encode([
        'success' => true,
        'produit' => [
            'id'                => $id,
            'code_barres'       => $codeBarres,
            'nom'               => $nom,
            'prix_achat_actuel' => $prixAchat,
            'prix_vente'        => $prixVente,
            'quantite_stock'    => $quantiteStock,
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    error_log('Erreur ajouter_produit : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => "Erreur lors de l'enregistrement du produit.",
    ], JSON_UNESCAPED_UNICODE);
}