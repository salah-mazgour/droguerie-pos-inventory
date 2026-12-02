<?php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/config/db.php";

$raw = file_get_contents("php://input");
$input = json_decode($raw, true);
$panier = $input["panier"] ?? [];

if (!is_array($panier) || count($panier) === 0) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Panier khawi."]);
    exit;
}

try {
    $pdo->beginTransaction();

    $totalVente = 0;
    $beneficeTotal = 0;
    $lignesPreparees = [];

    // 1. Vérifier stock o prise de prix depuis base de données
    $stmtProduit = $pdo->prepare(
        "SELECT id, nom, prix_vente, prix_achat_actuel, quantite_stock
         FROM produits
         WHERE id = :id
         FOR UPDATE"
    );

    foreach ($panier as $item) {
        $produitId = (int) ($item["id"] ?? 0);
        $qte = (int) ($item["quantite"] ?? 0);

        if ($produitId <= 0 || $qte <= 0) {
            throw new Exception("Donnees dyal panier ghalta.");
        }

        $stmtProduit->execute([":id" => $produitId]);
        $prod = $stmtProduit->fetch(PDO::FETCH_ASSOC);

        if (!$prod) {
            throw new Exception("Produit id #$produitId ma kaynch.");
        }

        if ((int) $prod["quantite_stock"] < $qte) {
            throw new Exception("Stock na9ss f: " . $prod["nom"] . " (Disponible: " . $prod["quantite_stock"] . ")");
        }

        $prixVente = (float) $prod["prix_vente"];
        $prixAchat = (float) $prod["prix_achat_actuel"];
        $beneficeLigne = ($prixVente - $prixAchat) * $qte;
        $sousTotal = $prixVente * $qte;

        $totalVente += $sousTotal;
        $beneficeTotal += $beneficeLigne;

        $lignesPreparees[] = [
            "produit_id" => $produitId,
            "quantite" => $qte,
            "prix_vente_unitaire" => $prixVente,
            "prix_achat_unitaire" => $prixAchat,
            "benefice_ligne" => $beneficeLigne
        ];
    }

    // 2. Insertion f table ventes
    $stmtVente = $pdo->prepare(
        "INSERT INTO ventes (total_vente, benefice_total)
         VALUES (:total_vente, :benefice_total)"
    );
    $stmtVente->execute([
        ":total_vente" => $totalVente,
        ":benefice_total" => $beneficeTotal
    ]);
    $venteId = (int) $pdo->lastInsertId();

    // 3. Insertion f details_ventes + mise a jour stock
    $stmtDetail = $pdo->prepare(
        "INSERT INTO details_ventes
         (vente_id, produit_id, quantite, prix_vente_unitaire, prix_achat_unitaire, benefice_ligne)
         VALUES (:vente_id, :produit_id, :quantite, :prix_vente, :prix_achat, :benefice)"
    );

    $stmtStock = $pdo->prepare(
        "UPDATE produits
         SET quantite_stock = quantite_stock - :qte
         WHERE id = :id"
    );

    foreach ($lignesPreparees as $ligne) {
        $stmtDetail->execute([
            ":vente_id" => $venteId,
            ":produit_id" => $ligne["produit_id"],
            ":quantite" => $ligne["quantite"],
            ":prix_vente" => $ligne["prix_vente_unitaire"],
            ":prix_achat" => $ligne["prix_achat_unitaire"],
            ":benefice" => $ligne["benefice_ligne"]
        ]);

        $stmtStock->execute([
            ":qte" => $ligne["quantite"],
            ":id" => $ligne["produit_id"]
        ]);
    }

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "vente_id" => $venteId,
        "total_vente" => round($totalVente, 2),
        "benefice_total" => round($beneficeTotal, 2)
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