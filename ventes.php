<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/layout.php';

$feedback = '';
$error = '';

// Annulation d'une vente avec remise en stock transactionnelle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'annuler') {
    $venteId = filter_input(INPUT_POST, 'vente_id', FILTER_VALIDATE_INT);

    if (!$venteId || $venteId <= 0) {
        $error = 'Identifiant de vente invalide.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmtVente = $pdo->prepare(
                'SELECT id, statut FROM ventes WHERE id = :id FOR UPDATE'
            );
            $stmtVente->execute([':id' => $venteId]);
            $vente = $stmtVente->fetch();

            if (!$vente) {
                throw new RuntimeException('Vente introuvable.');
            }

            if ($vente['statut'] === 'annulee') {
                throw new RuntimeException('Cette vente est déjà annulée.');
            }

            $stmtLignes = $pdo->prepare(
                'SELECT produit_id, quantite
                 FROM details_ventes
                 WHERE vente_id = :vente_id
                 ORDER BY produit_id ASC'
            );
            $stmtLignes->execute([':vente_id' => $venteId]);
            $lignes = $stmtLignes->fetchAll();

            $stmtRestock = $pdo->prepare(
                'UPDATE produits
                 SET quantite_stock = ROUND(quantite_stock + :qte, 2)
                 WHERE id = :id'
            );

            foreach ($lignes as $ligne) {
                $stmtRestock->execute([
                    ':qte' => round((float) $ligne['quantite'], 2),
                    ':id'  => (int) $ligne['produit_id'],
                ]);
            }

            $stmtAnnuler = $pdo->prepare(
                "UPDATE ventes SET statut = 'annulee' WHERE id = :id"
            );
            $stmtAnnuler->execute([':id' => $venteId]);

            $pdo->commit();
            $feedback = "Vente #$venteId annulée et stock réintégré.";
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Erreur annulation vente : ' . $e->getMessage());
            $error = "Erreur lors de l'annulation de la vente.";
        }
    }
}

$dateFiltre = trim((string) ($_GET['date'] ?? ''));
$sql = 'SELECT
            v.id,
            v.date_vente,
            v.total_vente,
            v.benefice_total,
            v.statut,
            COUNT(dv.id) AS nb_lignes
        FROM ventes v
        LEFT JOIN details_ventes dv ON dv.vente_id = v.id';
$params = [];

if ($dateFiltre !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFiltre)) {
    $sql .= ' WHERE DATE(v.date_vente) = :date_filtre';
    $params[':date_filtre'] = $dateFiltre;
}

$sql .= ' GROUP BY v.id, v.date_vente, v.total_vente, v.benefice_total, v.statut
          ORDER BY v.date_vente DESC, v.id DESC
          LIMIT 100';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ventes = $stmt->fetchAll();

renderHead('Historique des ventes');
renderNav('ventes');
?>
<main class="shell">
  <div class="ph">
    <div>
      <h1>Historique des ventes</h1>
      <p>Consultez les tickets, imprimez un reçu ou annulez une vente avec remise en stock automatique.</p>
    </div>
    <a href="caisse.php" class="btn primary">+ Nouvelle vente</a>
  </div>

  <?php if ($feedback !== ''): ?>
    <div class="msg-bar"><?= htmlspecialchars($feedback) ?></div>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <div class="msg-bar" style="border-color:var(--danger);color:var(--danger)"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <section class="card">
    <form method="GET" style="padding:14px;border-bottom:1.5px solid var(--ink);display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
      <input type="date" name="date" class="inp" style="max-width:200px" value="<?= htmlspecialchars($dateFiltre) ?>">
      <button type="submit" class="btn">Filtrer par date</button>
      <?php if ($dateFiltre !== ''): ?>
        <a href="ventes.php" class="btn ghost">Toutes les dates</a>
      <?php endif; ?>
    </form>

    <?php if (count($ventes) === 0): ?>
      <div class="empty">Aucune vente enregistrée pour cette période.</div>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Ticket</th>
            <th>Date &amp; heure</th>
            <th class="num">Articles</th>
            <th class="num">Total vente</th>
            <th class="num">Bénéfice</th>
            <th>Statut</th>
            <th class="num">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($ventes as $v): ?>
            <?php $estAnnulee = ($v['statut'] === 'annulee'); ?>
            <tr class="<?= $estAnnulee ? 'crit' : '' ?>">
              <td class="mono"><strong>#<?= (int) $v['id'] ?></strong></td>
              <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($v['date_vente']))) ?></td>
              <td class="num"><?= (int) $v['nb_lignes'] ?></td>
              <td class="num"><strong><?= number_format((float) $v['total_vente'], 2) ?> DH</strong></td>
              <td class="num"><?= number_format((float) $v['benefice_total'], 2) ?> DH</td>
              <td>
                <?php if ($estAnnulee): ?>
                  <span class="badge out">Annulée</span>
                <?php else: ?>
                  <span class="badge ok">Validée</span>
                <?php endif; ?>
              </td>
              <td class="num" style="white-space:nowrap;">
                <a href="ticket.php?id=<?= (int) $v['id'] ?>" class="btn sm ghost">Ticket</a>
                <?php if (!$estAnnulee): ?>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('Annuler la vente #<?= (int) $v['id'] ?> et remettre les articles en stock ?');">
                    <input type="hidden" name="action" value="annuler">
                    <input type="hidden" name="vente_id" value="<?= (int) $v['id'] ?>">
                    <button type="submit" class="btn sm ghost" style="color:var(--danger);border-color:var(--danger);">Annuler</button>
                  </form>
                <?php endif; ?>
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