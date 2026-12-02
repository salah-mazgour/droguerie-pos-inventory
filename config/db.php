<?php
$host = "127.0.0.1";
$port = "3307";
$dbname = "droguerie_db";
$username = "root";
$password = "";
$charset = "utf8mb4";

$dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    http_response_code(500);
    die("Erreur de connexion à la base de données : " . htmlspecialchars($e->getMessage()));
}