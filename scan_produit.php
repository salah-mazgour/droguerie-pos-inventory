<?php
header("Content-Type: application/json; charset=utf-8");
require_once __DIR__ . "/config/db.php";

$raw = file_get_contents("php://input");
$input = json_decode($raw, true);
$code = trim($input["code_barres"] ?? "");

if ($code === "") {
    echo json_encode(["found" => false]);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT id, code_barres, nom, prix_vente, prix_achat_actuel, quantite_stock
         FROM produits
         WHERE code_barres = :code
         LIMIT 1"
    );
    $stmt->execute([":code" => $code]);
    $produit = $stmt->fetch();

    if (!$produit) {
        echo json_encode(["found" => false]);
        exit;
    }

    echo json_encode([
        "found" => true,
        "produit" => $produit
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["found" => false, "error" => "Erreur base de données"]);
}