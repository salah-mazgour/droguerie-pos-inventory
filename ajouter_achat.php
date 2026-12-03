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

$articles = $input['articles'] ?? [];
if (!is_array($articles) || count($articles) === 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => "Aucun article trouvé dans l'entrée de stock.",
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$fournisseurId = null;
if (isset($input['fournisseur_id']) && $input['fournisseur_id'] !== '' && $input['fournisseur_id'] !== null) {
    $parsedFournisseur = filter_var($input['fournisseur_id'], FILTER_VALIDATE_INT);
    if ($parsedFournisseur === false || $parsedFournisseur <= 0) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Fournisseur sélectionné invalide.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $fournisseurId = $parsedFournisseur;
}

try {
    $pdo->beginTransaction();

    if ($fournisseurId !== null) {
        $stmtFournisseur = $pdo->prepare('SELECT id FROM fournisseurs WHERE id = :id LIMIT 1');
        $stmtFournisseur->execute([':id' => $fournisseurId]);
        if (!$stmtFournisseur->fetch()) {
            throw new InvalidArgumentException("Fournisseur introuvable (ID #$fournisseurId).");
        }
    }

    $totalAchat = 0.0;
    $lignesValidees = [];

    $stmtCheck = $pdo->prepare(
        'SELECT id, nom FROM produits WHERE id = :id FOR UPDATE'
    );

    foreach ($articles as $art) {
        if (!is_array($art)) {
            throw new InvalidArgumentException("Format d'article invalide.");
        }

        $produitId = filter_var($art['produit_id'] ?? 0, FILTER_VALIDATE_INT);
        $qteRaw = $art['quantite'] ?? null;
        $prixRaw = $art['prix_achat_unitaire'] ?? null;

        if ($produitId === false || $produitId <= 0 || !is_numeric($qteRaw) || !is_numeric($prixRaw)) {
            throw new InvalidArgumentException("Données d'achat invalides (produit, quantité ou prix d'achat).");
        }

        $qte = round((float) $qteRaw, 2);
        $prixAchat = round((float) $prixRaw, 2);

        if ($qte <= 0 || $prixAchat < 0) {
            throw new InvalidArgumentException("La quantité doit être supérieure à 0 et le prix d'achat positif ou nul.");
        }

        $stmtCheck->execute([':id' => $produitId]);
        $prod = $stmtCheck->fetch();

        if (!$prod) {
            throw new InvalidArgumentException("Produit introuvable (ID #$produitId).");
        }

        $sousTotalAchat = round($prixAchat * $qte, 2);
        $totalAchat = round($totalAchat + $sousTotalAchat, 2);

        $lignesValidees[] = [
            'produit_id'          => $produitId,
            'quantite'            => $qte,
            'prix_achat_unitaire' => $prixAchat,
        ];
    }

    $stmtAchat = $pdo->prepare(
        'INSERT INTO achats (fournisseur_id, total_achat) VALUES (:fournisseur_id, :total_achat)'
    );
    $stmtAchat->execute([
        ':fournisseur_id' => $fournisseurId,
        ':total_achat'    => $totalAchat,
    ]);
    $achatId = (int) $pdo->lastInsertId();

    $stmtDetailAchat = $pdo->prepare(
        'INSERT INTO details_achats (achat_id, produit_id, quantite, prix_achat_unitaire)
         VALUES (:achat_id, :produit_id, :quantite, :prix_achat)'
    );

    $stmtUpdateProduit = $pdo->prepare(
        'UPDATE produits
         SET quantite_stock = ROUND(quantite_stock + :qte, 2),
             prix_achat_actuel = :prix_achat
         WHERE id = :id'
    );

    foreach ($lignesValidees as $ligne) {
        $stmtDetailAchat->execute([
            ':achat_id'   => $achatId,
            ':produit_id' => $ligne['produit_id'],
            ':quantite'   => $ligne['quantite'],
            ':prix_achat' => $ligne['prix_achat_unitaire'],
        ]);

        $stmtUpdateProduit->execute([
            ':qte'        => $ligne['quantite'],
            ':prix_achat' => $ligne['prix_achat_unitaire'],
            ':id'         => $ligne['produit_id'],
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success'     => true,
        'achat_id'    => $achatId,
        'total_achat' => round($totalAchat, 2),
    ], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Erreur ajouter_achat : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => "Une erreur interne est survenue lors de l'enregistrement de l'achat.",
    ], JSON_UNESCAPED_UNICODE);
}