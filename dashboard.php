<?php
require_once __DIR__ . "/config/db.php";
require_once __DIR__ . "/includes/layout.php";

try {
    $sqlJour = "SELECT
                    COALESCE(SUM(total_vente), 0) AS total_ventes,
                    COALESCE(SUM(benefice_total), 0) AS benefice_total
                FROM ventes
                WHERE DATE(date_vente) = CURDATE()";
    $statsJour = $pdo->query($sqlJour)->fetch();

    $sqlMois = "SELECT
                    COALESCE(SUM(total_vente), 0) AS total_ventes,
                    COALESCE(SUM(benefice_total), 0) AS benefice_total
                FROM ventes
                WHERE YEAR(date_vente) = YEAR(CURDATE())
                  AND MONTH(date_vente) = MONTH(CURDATE())";
    $statsMois = $pdo->query($sqlMois)->fetch();

    $sqlStockFaible = "SELECT
                           id,
                           code_barres,
                           nom,
                           quantite_stock,
                           seuil_alerte,
                           prix_achat_actuel
                       FROM produits
                       WHERE quantite_stock <= seuil_alerte
                       ORDER BY quantite_stock ASC, nom ASC";
    $produitsFaibles = $pdo->query($sqlStockFaible)->fetchAll();
} catch (PDOException $e) {
    die("Erreur base de données : " . htmlspecialchars($e->getMessage()));
}

$caJour = (float) $statsJour["total_ventes"];
$profJour = (float) $statsJour["benefice_total"];
$caMois = (float) $statsMois["total_ventes"];
$profMois = (float) $statsMois["benefice_total"];

renderHead("Tableau de bord");
renderNav("dashboard");
?>
<main class="shell">
  <div class="ph">
    <div>
      <h1>Tableau de bord</h1>
      <p>Suivi des ventes, du bénéfice net et des alertes de stock faible.</p>
    </div>
    <a href="caisse.php" class="btn primary">+ Nouvelle vente</a>
  </div>

  <div class="kpis">
    <div class="card kpi dark">
      <small>Ventes aujourd'hui</small>
      <strong><?= number_format($caJour, 2) ?> DH</strong>
      <em>Chiffre d'affaires du jour</em>
    </div>
    <div class="card kpi">
      <small>Bénéfice aujourd'hui</small>
      <strong><?= number_format($profJour, 2) ?> DH</strong>
      <em>Marge : <?= $caJour > 0 ? round(($profJour / $caJour) * 100) : 0 ?>%</em>
    </div>
    <div class="card kpi">
      <small>Ventes ce mois-ci</small>
      <strong><?= number_format($caMois, 2) ?> DH</strong>
      <em>Chiffre d'affaires mensuel</em>
    </div>
    <div class="card kpi">
      <small>Bénéfice ce mois-ci</small>
      <strong><?= number_format($profMois, 2) ?> DH</strong>
      <em>Marge : <?= $caMois > 0 ? round(($profMois / $caMois) * 100) : 0 ?>%</em>
    </div>
  </div>

  <section class="card">
    <div class="sechead">
      <h2>Alertes stock faible <span class="count"><?= count($produitsFaibles) ?></span></h2>
      <a href="produits.php" class="btn sm ghost">Voir tous les produits</a>
    </div>

    <?php if (count($produitsFaibles) === 0): ?>
      <div class="empty">Aucun produit en stock faible actuellement.</div>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Code-barres</th>
            <th>Produit</th>
            <th>Stock</th>
            <th class="num">Seuil</th>
            <th class="num">Dernier achat</th>
            <th class="num">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($produitsFaibles as $p): ?>
            <?php
              $qte = (int) $p["quantite_stock"];
              $seuil = (int) $p["seuil_alerte"];
              $etat = $qte <= 0 ? "out" : "low";
              $labelEtat = $qte <= 0 ? "Rupture" : "Faible";
            ?>
            <tr class="<?= $qte <= 0 ? "crit" : "" ?>">
              <td class="mono"><?= htmlspecialchars($p["code_barres"] ?? "Sans code") ?></td>
              <td><strong><?= htmlspecialchars($p["nom"]) ?></strong></td>
              <td><span class="badge <?= $etat ?>"><?= $labelEtat ?> · <?= $qte ?></span></td>
              <td class="num"><?= $seuil ?></td>
              <td class="num"><?= number_format((float) $p["prix_achat_actuel"], 2) ?> DH</td>
              <td class="num"><a href="achats.php?produit_id=<?= (int) $p["id"] ?>" class="btn sm">Réapprovisionner →</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>
</main>
</body>
</html>