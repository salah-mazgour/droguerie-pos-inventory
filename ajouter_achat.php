<?php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/config/db.php";

$raw = file_get_contents("php://input");
$input = json_decode($raw, true);
$articles = $input["articles"] ?? [];

if (!is_array($articles) || count($articles) === 0) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Makaynin-ch des articles f l'achat."]);
    exit;
}

try {
    $pdo->beginTransaction();

    $totalAchat = 0;
    $lignesValidees = [];

    $stmtCheck = $pdo->prepare(
        "SELECT id, nom FROM produits WHERE id = :id FOR UPDATE"
    );

    foreach ($articles as $art) {
        $produitId = (int) ($art["produit_id"] ?? 0);
        $qte = (int) ($art["quantite"] ?? 0);
        $prixAchat = (float) ($art["prix_achat_unitaire"] ?? -1);

        if ($produitId <= 0 || $qte <= 0 || $prixAchat < 0) {
            throw new Exception("Donnees dyal l'achat ghalta (checki produit, quantité o prix d'achat).");
        }

        $stmtCheck->execute([":id" => $produitId]);
        $prod = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$prod) {
            throw new Exception("Produit id #$produitId ma kaynch.");
        }

        $sousTotalAchat = $prixAchat * $qte;
        $totalAchat += $sousTotalAchat;

        $lignesValidees[] = [
            "produit_id" => $produitId,
            "quantite" => $qte,
            "prix_achat_unitaire" => $prixAchat
        ];
    }

    // 1. Insertion dans la table des achats
    $stmtAchat = $pdo->prepare(
        "INSERT INTO achats (total_achat) VALUES (:total_achat)"
    );
    $stmtAchat->execute([
        ":total_achat" => $totalAchat
    ]);
    $achatId = (int) $pdo->lastInsertId();

    // 2. Insertion dans details_achats + mise a jour stock et prix_achat_actuel
    $stmtDetailAchat = $pdo->prepare(
        "INSERT INTO details_achats (achat_id, produit_id, quantite, prix_achat_unitaire)
         VALUES (:achat_id, :produit_id, :quantite, :prix_achat)"
    );

    $stmtUpdateProduit = $pdo->prepare(
        "UPDATE produits
         SET quantite_stock = quantite_stock + :qte,
             prix_achat_actuel = :prix_achat
         WHERE id = :id"
    );

    foreach ($lignesValidees as $ligne) {
        $stmtDetailAchat->execute([
            ":achat_id" => $achatId,
            ":produit_id" => $ligne["produit_id"],
            ":quantite" => $ligne["quantite"],
            ":prix_achat" => $ligne["prix_achat_unitaire"]
        ]);

        $stmtUpdateProduit->execute([
            ":qte" => $ligne["quantite"],
            ":prix_achat" => $ligne["prix_achat_unitaire"],
            ":id" => $ligne["produit_id"]
        ]);
    }

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "achat_id" => $achatId,
        "total_achat" => round($totalAchat, 2)
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}