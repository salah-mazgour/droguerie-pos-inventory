<?php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/config/db.php";

$raw = file_get_contents("php://input");
$input = json_decode($raw, true);

$codeBarres = trim($input["code_barres"] ?? "");
$nom = trim($input["nom"] ?? "");
$prixAchat = isset($input["prix_achat_actuel"]) ? (float) $input["prix_achat_actuel"] : 0.0;
$prixVente = isset($input["prix_vente"]) ? (float) $input["prix_vente"] : 0.0;
$quantiteStock = isset($input["quantite_stock"]) ? (int) $input["quantite_stock"] : 0;

if ($nom === "" || $prixVente <= 0 || $prixAchat < 0 || $quantiteStock < 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Données invalides : vérifiez le nom et les prix/quantités."
    ]);
    exit;
}

try {
    if ($codeBarres !== "") {
        $stmtCheck = $pdo->prepare("SELECT id FROM produits WHERE code_barres = :code LIMIT 1");
        $stmtCheck->execute([":code" => $codeBarres]);
        if ($stmtCheck->fetch()) {
            http_response_code(409);
            echo json_encode([
                "success" => false,
                "message" => "Had code barres deja kayn f la base."
            ]);
            exit;
        }
    } else {
        $codeBarres = null;
    }

    $stmt = $pdo->prepare(
        "INSERT INTO produits (code_barres, nom, prix_achat_actuel, prix_vente, quantite_stock)
         VALUES (:code_barres, :nom, :prix_achat, :prix_vente, :quantite_stock)"
    );
    $stmt->execute([
        ":code_barres" => $codeBarres,
        ":nom" => $nom,
        ":prix_achat" => $prixAchat,
        ":prix_vente" => $prixVente,
        ":quantite_stock" => $quantiteStock,
    ]);

    $id = (int) $pdo->lastInsertId();

    echo json_encode([
        "success" => true,
        "produit" => [
            "id" => $id,
            "code_barres" => $codeBarres,
            "nom" => $nom,
            "prix_achat_actuel" => $prixAchat,
            "prix_vente" => $prixVente,
            "quantite_stock" => $quantiteStock,
        ]
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Erreur f l'enregistrement dyal produit."
    ]);
}