<?php
require_once __DIR__ . '/config/db.php';

$type = $_GET['type'] ?? 'produits';

header('Content-Type: text/csv; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'w');
if ($out === false) {
    http_response_code(500);
    exit;
}

// BOM UTF-8 pour ouverture propre dans Excel
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

if ($type === 'ventes') {
    header('Content-Disposition: attachment; filename="ventes_droguerie_' . date('Y-m-d') . '.csv"');
    fputcsv($out, ['ID Ticket', 'Date', 'Total Vente (DH)', 'Benefice (DH)', 'Statut'], ';');

    $stmt = $pdo->query(
        'SELECT id, date_vente, total_vente, benefice_total, statut
         FROM ventes
         ORDER BY date_vente DESC, id DESC'
    );
    while ($row = $stmt->fetch()) {
        fputcsv($out, [
            (int) $row['id'],
            (string) $row['date_vente'],
            number_format((float) $row['total_vente'], 2, '.', ''),
            number_format((float) $row['benefice_total'], 2, '.', ''),
            (string) $row['statut'],
        ], ';');
    }
} else {
    header('Content-Disposition: attachment; filename="produits_stock_' . date('Y-m-d') . '.csv"');
    fputcsv($out, ['ID', 'Code-barres', 'Nom', 'Prix Achat (DH)', 'Prix Vente (DH)', 'Quantite Stock', 'Seuil Alerte'], ';');

    $stmt = $pdo->query(
        'SELECT id, code_barres, nom, prix_achat_actuel, prix_vente, quantite_stock, seuil_alerte
         FROM produits
         ORDER BY nom ASC'
    );
    while ($row = $stmt->fetch()) {
        fputcsv($out, [
            (int) $row['id'],
            (string) ($row['code_barres'] ?? ''),
            (string) $row['nom'],
            number_format((float) $row['prix_achat_actuel'], 2, '.', ''),
            number_format((float) $row['prix_vente'], 2, '.', ''),
            number_format((float) $row['quantite_stock'], 2, '.', ''),
            number_format((float) $row['seuil_alerte'], 2, '.', ''),
        ], ';');
    }
}

fclose($out);
exit;