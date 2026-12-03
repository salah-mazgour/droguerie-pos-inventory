<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/layout.php';

$feedback = '';
$error = '';

function formatQuantite(float $qte): string
{
    $arrondi = round($qte, 2);
    return fmod($arrondi, 1.0) === 0.0
        ? (string) (int) $arrondi
        : number_format($arrondi, 2, '.', '');
}

// Ajout manuel d'un produit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $codeBarres = trim((string) ($_POST['code_barres'] ?? ''));
    $nom = trim((string) ($_POST['nom'] ?? ''));
    $prixAchat = isset($_POST['prix_achat_actuel']) && is_numeric($_POST['prix_achat_actuel'])
        ? round((float) $_POST['prix_achat_actuel'], 2)
        : -1.0;
    $prixVente = isset($_POST['prix_vente']) && is_numeric($_POST['prix_vente'])
        ? round((float) $_POST['prix_vente'], 2)
        : -1.0;
    $quantiteStock = isset($_POST['quantite_stock']) && is_numeric($_POST['quantite_stock'])
        ? round((float) $_POST['quantite_stock'], 2)
        : -1.0;
    $seuilAlerte = isset($_POST['seuil_alerte']) && is_numeric($_POST['seuil_alerte'])
        ? max(0.0, round((float) $_POST['seuil_alerte'], 2))
        : 5.0;

    if ($nom === '' || $prixAchat < 0 || $prixVente < 0 || $quantiteStock < 0) {
        $error = 'Veuillez renseigner un nom valide et des montants/quantités positifs ou nuls.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO produits (code_barres, nom, prix_achat_actuel, prix_vente, quantite_stock, seuil_alerte)
                 VALUES (:code_barres, :nom, :prix_achat, :prix_vente, :quantite_stock, :seuil_alerte)'
            );
            $stmt->execute([
                ':code_barres'    => $codeBarres !== '' ? $codeBarres : null,
                ':nom'            => $nom,
                ':prix_achat'     => $prixAchat,
                ':prix_vente'     => $prixVente,
                ':quantite_stock' => $quantiteStock,
                ':seuil_alerte'   => $seuilAlerte,
            ]);
            $feedback = 'Produit ajouté : ' . $nom;
        } catch (PDOException $e) {
            error_log('Erreur création produit : ' . $e->getMessage());
            $error = "Erreur lors de l'ajout (vérifiez l'unicité du code-barres).";
        }
    }
}

// Suppression d'un produit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
    if ($id !== false && $id > 0) {
        try {
            $stmt = $pdo->prepare('DELETE FROM produits WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $feedback = 'Produit supprimé.';
        } catch (PDOException $e) {
            error_log('Erreur suppression produit : ' . $e->getMessage());
            $error = 'Impossible de supprimer ce produit (il est lié à des ventes ou des achats).';
        }
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$sql = 'SELECT id, code_barres, nom, prix_achat_actuel, prix_vente, quantite_stock, seuil_alerte
        FROM produits';
$params = [];

if ($q !== '') {
    $sql .= ' WHERE nom LIKE :q OR code_barres LIKE :q';
    $params[':q'] = '%' . $q . '%';
}
$sql .= ' ORDER BY nom ASC';

$stmtList = $pdo->prepare($sql);
$stmtList->execute($params);
$produits = $stmtList->fetchAll();

renderHead('Produits');
renderNav('produits');
?>
<main class="shell">
  <div class="ph">
    <div>
      <h1>Produits &amp; Stock</h1>
      <p><?= count($produits) ?> produit(s) affiché(s)</p>
    </div>
  </div>

  <?php if ($feedback !== ''): ?>
    <div class="msg-bar"><?= htmlspecialchars($feedback) ?></div>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <div class="msg-bar" style="border-color:var(--danger);color:var(--danger)"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <section class="card" style="padding:16px;margin-bottom:20px;">
    <h2 style="margin:0 0 12px;font-size:16px;">Ajouter un produit</h2>
    <form method="POST">
      <input type="hidden" name="action" value="create">
      <div class="meta" style="padding:0 0 12px;border:0;">
        <div class="field">
          <label for="code_barres">Code-barres</label>
          <input type="text" id="code_barres" name="code_barres" class="inp mono" placeholder="Optionnel">
        </div>
        <div class="field">
          <label for="nom">Nom du produit</label>
          <input type="text" id="nom" name="nom" class="inp" required>
        </div>
        <div class="field">
          <label for="seuil_alerte">Seuil d'alerte</label>
          <input type="number" step="0.01" id="seuil_alerte" name="seuil_alerte" class="inp" min="0" value="5">
        </div>
      </div>
      <div class="meta" style="padding:0 0 14px;border:0;">
        <div class="field">
          <label for="prix_achat_actuel">Prix d'achat (DH)</label>
          <input type="number" step="0.01" min="0" id="prix_achat_actuel" name="prix_achat_actuel" class="inp" required>
        </div>
        <div class="field">
          <label for="prix_vente">Prix de vente (DH)</label>
          <input type="number" step="0.01" min="0" id="prix_vente" name="prix_vente" class="inp" required>
        </div>
        <div class="field">
          <label for="quantite_stock">Stock initial</label>
          <input type="number" step="0.01" min="0" id="quantite_stock" name="quantite_stock" class="inp" value="0" required>
        </div>
      </div>
      <button type="submit" class="btn primary">Enregistrer le produit</button>
    </form>
  </section>

  <section class="card">
    <form method="GET" style="padding:14px;border-bottom:1.5px solid var(--ink);display:flex;gap:10px;flex-wrap:wrap;">
      <input type="text" name="q" class="inp" style="max-width:340px" placeholder="Rechercher par nom ou code-barres…" value="<?= htmlspecialchars($q) ?>">
      <button type="submit" class="btn">Filtrer</button>
      <?php if ($q !== ''): ?>
        <a href="produits.php" class="btn ghost">Réinitialiser</a>
      <?php endif; ?>
    </form>

    <?php if (count($produits) === 0): ?>
      <div class="empty">Aucun produit trouvé.</div>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Code-barres</th>
            <th>Produit</th>
            <th class="num">Prix achat</th>
            <th class="num">Prix vente</th>
            <th>Stock</th>
            <th class="num">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($produits as $p): ?>
            <?php
              $qte = round((float) $p['quantite_stock'], 2);
              $seuil = round((float) $p['seuil_alerte'], 2);
              $etat = $qte <= 0 ? 'out' : ($qte <= $seuil ? 'low' : 'ok');
              $labelEtat = $qte <= 0 ? 'Rupture' : ($qte <= $seuil ? 'Faible' : 'En stock');
            ?>
            <tr>
              <td class="mono"><?= htmlspecialchars($p['code_barres'] ?? '—') ?></td>
              <td><strong><?= htmlspecialchars($p['nom']) ?></strong></td>
              <td class="num"><?= number_format((float) $p['prix_achat_actuel'], 2) ?> DH</td>
              <td class="num"><strong><?= number_format((float) $p['prix_vente'], 2) ?> DH</strong></td>
              <td><span class="badge <?= $etat ?>"><?= $labelEtat ?> · <?= formatQuantite($qte) ?></span></td>
              <td class="num">
                <form method="POST" style="display:inline;" onsubmit="return confirm('Supprimer ce produit ?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                  <button type="submit" class="btn sm ghost">Supprimer</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>
</main>
</body>
</html>