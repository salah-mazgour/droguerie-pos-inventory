<?php

function sendDbError(bool $isJsonEndpoint, string $message): never
{
    http_response_code(500);

    if ($isJsonEndpoint) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Erreur</title></head><body>';
        echo '<p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>';
        echo '</body></html>';
    }

    exit;
}

function getDbConnection(bool $isJsonEndpoint = false): PDO
{
    static $pdoInstance = null;

    if ($pdoInstance instanceof PDO) {
        return $pdoInstance;
    }

    $localConfigPath = __DIR__ . '/db.local.php';
    if (!file_exists($localConfigPath)) {
        error_log('Configuration manquante : config/db.local.php introuvable.');
        sendDbError($isJsonEndpoint, 'Configuration de la base de données manquante.');
    }

    $config = require $localConfigPath;
    if (!is_array($config)) {
        error_log('Configuration invalide : config/db.local.php doit retourner un tableau.');
        sendDbError($isJsonEndpoint, 'Configuration de la base de données invalide.');
    }

    $host    = (string) ($config['host'] ?? '127.0.0.1');
    $port    = (string) ($config['port'] ?? '3307');
    $dbname  = (string) ($config['dbname'] ?? 'droguerie_db');
    $user    = (string) ($config['user'] ?? 'root');
    $pass    = (string) ($config['pass'] ?? '');
    $charset = (string) ($config['charset'] ?? 'utf8mb4');

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $dbname, $charset);

    try {
        $pdoInstance = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        return $pdoInstance;
    } catch (PDOException $e) {
        error_log('Erreur de connexion PDO : ' . $e->getMessage());
        sendDbError($isJsonEndpoint, 'Impossible de se connecter à la base de données pour le moment.');
    }
}

$isJsonRequest = defined('IS_JSON_ENDPOINT') && IS_JSON_ENDPOINT === true;
$pdo = getDbConnection($isJsonRequest);