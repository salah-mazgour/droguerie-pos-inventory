<?php
require_once __DIR__ . '/config/db.php';

$venteId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$venteId || $venteId <= 0) {
    http_response_code(400);
    die('Numéro de ticket invalide.');
}

try {
    $stmtVente = $pdo->prepare(
        'SELECT id, date_vente, total_vente, statut
         FROM ventes
         WHERE id = :id
         LIMIT 1'
    );
    $stmtVente->execute([':id' => $venteId]);
    $vente = $stmtVente->fetch();

    if (!$vente) {
        http_response_code(404);
        die('Ticket introuvable.');
    }

    $stmtDetails = $pdo->prepare(
        'SELECT dv.quantite, dv.prix_vente_unitaire, p.nom
         FROM details_ventes dv
         INNER JOIN produits p ON p.id = dv.produit_id
         WHERE dv.vente_id = :vente_id
         ORDER BY dv.id ASC'
    );
    $stmtDetails->execute([':vente_id' => $venteId]);
    $lignes = $stmtDetails->fetchAll();
} catch (PDOException $e) {
    error_log('Erreur ticket.php : ' . $e->getMessage());
    http_response_code(500);
    die('Erreur lors du chargement du ticket.');
}

function formatQteTicket(float $qte): string
{
    $arrondi = round($qte, 2);
    return fmod($arrondi, 1.0) === 0.0
        ? (string) (int) $arrondi
        : number_format($arrondi, 2, '.', '');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ticket #<?= (int) $vente['id'] ?> — Droguerie</title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      padding: 20px;
      background: #e9e9e6;
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      color: #0a0a0a;
      font-size: 13px;
    }
    .actions {
      max-width: 340px;
      margin: 0 auto 14px;
      display: flex;
      gap: 8px;
      justify-content: space-between;
    }
    .btn {
      border: 1.5px solid #0a0a0a;
      background: #fff;
      color: #0a0a0a;
      padding: 8px 12px;
      border-radius: 8px;
      text-decoration: none;
      font-family: system-ui, sans-serif;
      font-weight: 600;
      font-size: 13px;
      cursor: pointer;
    }
    .btn.primary { background: #0a0a0a; color: #fff; }
    .ticket {
      max-width: 340px;
      margin: 0 auto;
      background: #fff;
      border: 1.5px solid #0a0a0a;
      border-radius: 8px;
      padding: 18px 16px;
    }
    .center { text-align: center; }
    .title { font-size: 17px; font-weight: 700; margin: 0 0 4px; }
    .muted { color: #555; font-size: 12px; }
    .sep { border-top: 1px dashed #0a0a0a; margin: 12px 0; }
    table { width: 100%; border-collapse: collapse; }
    th {
      text-align: left;
      font-size: 11px;
      padding-bottom: 6px;
      border-bottom: 1px dashed #0a0a0a;
    }
    td { padding: 6px 0; vertical-align: top; }
    .num { text-align: right; white-space: nowrap; }
    .total-row {
      display: flex;
      justify-content: space-between;
      font-size: 16px;
      font-weight: 700;
    }
    .annulee {
      margin-top: 10px;
      padding: 6px;
      border: 1.5px solid #c81e1e;
      color: #c81e1e;
      text-align: center;
      font-weight: 700;
    }
    @media print {
      body { background: #fff; padding: 0; }
      .actions { display: none; }
      .ticket { border: 0; max-width: 100%; padding: 6px; }
    }
  </style>
</head>
<body>
  <div class="actions">
    <a href="ventes.php" class="btn">← Historique</a>
    <a href="caisse.php" class="btn">Caisse</a>
    <button type="button" class="btn primary" onclick="window.print()">Imprimer</button>
  </div>

  <div class="ticket">
    <div class="center">
      <p class="title">DROGUERIE</p>
      <div class="muted">Quincaillerie · Peinture · Bricolage</div>
      <div class="muted" style="margin-top:6px;">
        Ticket N° #<?= (int) $vente['id'] ?><br>
        Date : <?= htmlspecialchars(date('d/m/Y H:i', strtotime($vente['date_vente']))) ?>
      </div>
    </div>

    <?php if (($vente['statut'] ?? 'validee') === 'annulee'): ?>
      <div class="annulee">TICKET ANNULÉ</div>
    <?php endif; ?>

    <div class="sep"></div>

    <table>
      <thead>
        <tr>
          <th>Article</th>
          <th class="num">Qté</th>
          <th class="num">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($lignes as $l): ?>
          <?php
            $qte = (float) $l['quantite'];
            $pu = (float) $l['prix_vente_unitaire'];
            $sousTotal = round($qte * $pu, 2);
          ?>
          <tr>
            <td>
              <?= htmlspecialchars($l['nom']) ?><br>
              <span class="muted"><?= number_format($pu, 2) ?> DH</span>
            </td>
            <td class="num"><?= formatQteTicket($qte) ?></td>
            <td class="num"><?= number_format($sousTotal, 2) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="sep"></div>

    <div class="total-row">
      <span>TOTAL TTC</span>
      <span><?= number_format((float) $vente['total_vente'], 2) ?> DH</span>
    </div>

    <div class="sep"></div>
    <div class="center muted">Merci pour votre visite !</div>
  </div>
</body>
</html>