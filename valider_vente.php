<?php
define('IS_JSON_ENDPOINT', true);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/src/Exceptions/VenteException.php';

const MAX_LIGNES_PANIER = 100;
const MAX_QUANTITE_PAR_LIGNE = 100000.0;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée. Utilisez POST.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
if ($raw === false || trim($raw) === '') {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Le corps de la requête est vide.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode($raw, true);
if (json_last_error() !== JSON_ERROR_NONE || !is_array($input)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Données JSON invalides.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$panier = $input['panier'] ?? null;
if (!is_array($panier) || count($panier) === 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Le panier est vide.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (count($panier) > MAX_LIGNES_PANIER) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Le panier dépasse le nombre maximum de lignes autorisé (' . MAX_LIGNES_PANIER . ').',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Regrouper les quantités par ID produit et trier par ID pour éviter les deadlocks
$quantitesParProduit = [];

foreach ($panier as $item) {
    if (!is_array($item)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Format de ligne du panier invalide.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $produitId = filter_var($item['id'] ?? 0, FILTER_VALIDATE_INT);
    $qteRaw = $item['quantite'] ?? null;

    if ($produitId === false || $produitId <= 0 || !is_numeric($qteRaw)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Données du panier invalides (produit ou quantité).',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $qte = round((float) $qteRaw, 2);
    if ($qte <= 0 || $qte > MAX_QUANTITE_PAR_LIGNE) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'La quantité doit être supérieure à 0 et inférieure ou égale à ' . MAX_QUANTITE_PAR_LIGNE . '.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!isset($quantitesParProduit[$produitId])) {
        $quantitesParProduit[$produitId] = 0.0;
    }
    $quantitesParProduit[$produitId] = round($quantitesParProduit[$produitId] + $qte, 2);

    if ($quantitesParProduit[$produitId] > MAX_QUANTITE_PAR_LIGNE) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Quantité totale trop élevée pour un même produit.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

ksort($quantitesParProduit);

try {
    $pdo->beginTransaction();

    $totalVente = 0.0;
    $beneficeTotal = 0.0;
    $lignesPreparees = [];

    $stmtSelect = $pdo->prepare(
        'SELECT id, nom, prix_vente, prix_achat_actuel, quantite_stock
         FROM produits
         WHERE id = :id
         FOR UPDATE'
    );

    $stmtStock = $pdo->prepare(
        'UPDATE produits
         SET quantite_stock = ROUND(quantite_stock - :qte, 2)
         WHERE id = :id AND quantite_stock >= :qte_check'
    );

    foreach ($quantitesParProduit as $produitId => $qteDemandee) {
        $stmtSelect->execute([':id' => $produitId]);
        $prod = $stmtSelect->fetch();

        if (!$prod) {
            throw new VenteException("Produit introuvable (ID #$produitId).");
        }

        $stockDisponible = round((float) $prod['quantite_stock'], 2);
        if ($stockDisponible < $qteDemandee) {
            throw new VenteException(
                sprintf(
                    'Stock insuffisant pour "%s" (demandé : %.2f, disponible : %.2f).',
                    $prod['nom'],
                    $qteDemandee,
                    $stockDisponible
                )
            );
        }

        $stmtStock->execute([
            ':qte'       => $qteDemandee,
            ':id'        => $produitId,
            ':qte_check' => $qteDemandee,
        ]);

        if ($stmtStock->rowCount() !== 1) {
            throw new VenteException('Impossible de mettre à jour le stock pour "' . $prod['nom'] . '".');
        }

        $prixVente = round((float) $prod['prix_vente'], 2);
        $prixAchat = round((float) $prod['prix_achat_actuel'], 2);
        $sousTotal = round($prixVente * $qteDemandee, 2);
        $beneficeLigne = round(($prixVente - $prixAchat) * $qteDemandee, 2);

        $totalVente = round($totalVente + $sousTotal, 2);
        $beneficeTotal = round($beneficeTotal + $beneficeLigne, 2);

        $lignesPreparees[] = [
            'produit_id'          => $produitId,
            'quantite'            => $qteDemandee,
            'prix_vente_unitaire' => $prixVente,
            'prix_achat_unitaire' => $prixAchat,
            'benefice_ligne'      => $beneficeLigne,
        ];
    }

    $utilisateurId = isset($_SESSION['utilisateur_id']) ? (int) $_SESSION['utilisateur_id'] : null;

    $stmtVente = $pdo->prepare(
        'INSERT INTO ventes (utilisateur_id, total_vente, benefice_total)
         VALUES (:utilisateur_id, :total_vente, :benefice_total)'
    );
    $stmtVente->execute([
        ':utilisateur_id' => $utilisateurId,
        ':total_vente'    => $totalVente,
        ':benefice_total' => $beneficeTotal,
    ]);
    $venteId = (int) $pdo->lastInsertId();

    $stmtDetail = $pdo->prepare(
        'INSERT INTO details_ventes
         (vente_id, produit_id, quantite, prix_vente_unitaire, prix_achat_unitaire, benefice_ligne)
         VALUES (:vente_id, :produit_id, :quantite, :prix_vente, :prix_achat, :benefice)'
    );

    foreach ($lignesPreparees as $ligne) {
        $stmtDetail->execute([
            ':vente_id'   => $venteId,
            ':produit_id' => $ligne['produit_id'],
            ':quantite'   => $ligne['quantite'],
            ':prix_vente' => $ligne['prix_vente_unitaire'],
            ':prix_achat' => $ligne['prix_achat_unitaire'],
            ':benefice'   => $ligne['benefice_ligne'],
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success'        => true,
        'vente_id'       => $venteId,
        'total_vente'    => round($totalVente, 2),
        'benefice_total' => round($beneficeTotal, 2),
    ], JSON_UNESCAPED_UNICODE);
} catch (VenteException $e) {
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
    error_log('Erreur validation vente : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur interne est survenue lors de la validation de la vente.',
    ], JSON_UNESCAPED_UNICODE);
}