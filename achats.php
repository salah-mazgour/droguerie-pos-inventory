<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/layout.php';

$produits = $pdo->query(
    'SELECT id, nom, code_barres, prix_achat_actuel, quantite_stock
     FROM produits
     ORDER BY nom ASC'
)->fetchAll();

$fournisseurs = $pdo->query(
    'SELECT id, nom FROM fournisseurs ORDER BY nom ASC'
)->fetchAll();

$preselectId = isset($_GET['produit_id']) ? (int) $_GET['produit_id'] : 0;

renderHead('Entrées stock');
renderNav('achats');
?>
<main class="shell">
  <div class="ph">
    <div>
      <h1>Entrées de stock (Achats)</h1>
      <p>Ajoutez les quantités reçues (unités, mètres, kg) : le stock et le dernier prix d'achat sont mis à jour automatiquement.</p>
    </div>
  </div>

  <p id="achatMessage" class="msg-bar" role="status">Ajoutez une ou plusieurs lignes puis enregistrez l'entrée de stock.</p>

  <section class="card">
    <div style="padding:14px 16px;border-bottom:1.5px solid var(--ink);display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
      <div class="field" style="min-width:260px;flex:1;max-width:380px;">
        <label for="fournisseurSelect">Fournisseur (optionnel)</label>
        <select id="fournisseurSelect" class="inp">
          <option value="">— Sans fournisseur —</option>
          <?php foreach ($fournisseurs as $f): ?>
            <option value="<?= (int) $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if (count($fournisseurs) === 0): ?>
        <a href="fournisseurs.php" class="btn sm ghost">+ Ajouter un fournisseur</a>
      <?php endif; ?>
    </div>

    <div style="overflow-x:auto;">
      <table>
        <thead>
          <tr>
            <th>Produit</th>
            <th>Quantité reçue</th>
            <th>Prix d'achat unitaire (DH)</th>
            <th class="num">Sous-total</th>
            <th class="num">Action</th>
          </tr>
        </thead>
        <tbody id="lignesBody"></tbody>
      </table>
    </div>

    <div style="padding:12px 16px;border-top:1px solid var(--line);">
      <button type="button" id="ajouterLigneBtn" class="btn ghost">+ Ajouter une ligne</button>
    </div>

    <div class="sefoot">
      <div>
        <span class="muted">Total de l'entrée de stock</span><br>
        <strong><span id="totalAchat">0.00</span> DH</strong>
      </div>
      <button type="button" id="enregistrerAchatBtn" class="btn primary" style="height:48px;padding:0 24px;">
        Enregistrer l'entrée de stock
      </button>
    </div>
  </section>
</main>

<script>
  const CATALOGUE = <?= json_encode($produits, JSON_UNESCAPED_UNICODE) ?>;
  const PRESELECT_ID = <?= $preselectId ?>;

  const fournisseurSelect = document.getElementById("fournisseurSelect");
  const lignesBody = document.getElementById("lignesBody");
  const ajouterLigneBtn = document.getElementById("ajouterLigneBtn");
  const enregistrerAchatBtn = document.getElementById("enregistrerAchatBtn");
  const totalAchatEl = document.getElementById("totalAchat");
  const achatMessageEl = document.getElementById("achatMessage");

  let lignes = [];

  function arrondir2(val) {
    return Math.round((Number(val) || 0) * 100) / 100;
  }

  function creerLigneInitiale(produitId = 0) {
    const prod = CATALOGUE.find(p => Number(p.id) === Number(produitId)) || CATALOGUE[0];
    if (!prod) return null;
    return {
      produit_id: Number(prod.id),
      quantite: 1,
      prix_achat_unitaire: arrondir2(prod.prix_achat_actuel)
    };
  }

  function renderLignes() {
    if (CATALOGUE.length === 0) {
      lignesBody.innerHTML = `<tr><td colspan="5"><div class="empty" style="margin:0">Ajoutez d'abord un produit dans l'onglet Produits.</div></td></tr>`;
      totalAchatEl.textContent = "0.00";
      return;
    }

    lignesBody.innerHTML = "";
    let total = 0;

    lignes.forEach((l, idx) => {
      const qte = arrondir2(l.quantite);
      const prix = arrondir2(l.prix_achat_unitaire);
      const sousTotal = arrondir2(qte * prix);
      total = arrondir2(total + sousTotal);

      const optionsHtml = CATALOGUE.map(p =>
        `<option value="${p.id}" ${Number(p.id) === Number(l.produit_id) ? "selected" : ""}>${p.nom} (Stock: ${arrondir2(p.quantite_stock).toFixed(2)})</option>`
      ).join("");

      const tr = document.createElement("tr");
      tr.innerHTML = `
        <td><select class="inp" onchange="changerProduit(${idx}, this.value)">${optionsHtml}</select></td>
        <td><input type="number" step="0.01" min="0.01" class="inp" style="max-width:120px" value="${qte}" onchange="changerChamp(${idx}, 'quantite', this.value)"></td>
        <td><input type="number" step="0.01" min="0" class="inp" style="max-width:140px" value="${prix}" onchange="changerChamp(${idx}, 'prix_achat_unitaire', this.value)"></td>
        <td class="num"><strong>${sousTotal.toFixed(2)} DH</strong></td>
        <td class="num"><button type="button" class="btn sm ghost" onclick="supprimerLigne(${idx})">Supprimer</button></td>
      `;
      lignesBody.appendChild(tr);
    });

    totalAchatEl.textContent = total.toFixed(2);
  }

  function changerProduit(idx, newId) {
    const prod = CATALOGUE.find(p => Number(p.id) === Number(newId));
    lignes[idx].produit_id = Number(newId);
    if (prod) {
      lignes[idx].prix_achat_unitaire = arrondir2(prod.prix_achat_actuel);
    }
    renderLignes();
  }

  function changerChamp(idx, champ, val) {
    if (champ === "quantite") {
      const parsed = arrondir2(val);
      lignes[idx].quantite = parsed > 0 ? parsed : 0.01;
    } else {
      const parsed = arrondir2(val);
      lignes[idx].prix_achat_unitaire = parsed >= 0 ? parsed : 0;
    }
    renderLignes();
  }

  function supprimerLigne(idx) {
    lignes.splice(idx, 1);
    renderLignes();
  }

  ajouterLigneBtn.addEventListener("click", () => {
    const nl = creerLigneInitiale();
    if (nl) {
      lignes.push(nl);
      renderLignes();
    }
  });

  enregistrerAchatBtn.addEventListener("click", async () => {
    if (lignes.length === 0) {
      achatMessageEl.textContent = "Ajoutez au moins une ligne d'achat.";
      return;
    }

    const fournisseurVal = fournisseurSelect.value ? Number(fournisseurSelect.value) : null;

    try {
      const res = await fetch("ajouter_achat.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          fournisseur_id: fournisseurVal,
          articles: lignes
        })
      });
      const data = await res.json();

      if (!data.success) {
        achatMessageEl.textContent = "Erreur : " + data.message;
        return;
      }

      achatMessageEl.textContent = `Entrée de stock #${data.achat_id} enregistrée | Total : ${Number(data.total_achat).toFixed(2)} DH`;
      const premiereLigne = creerLigneInitiale();
      lignes = premiereLigne ? [premiereLigne] : [];
      renderLignes();
    } catch (err) {
      achatMessageEl.textContent = "Erreur de connexion au serveur.";
    }
  });

  const initLine = creerLigneInitiale(PRESELECT_ID);
  if (initLine) lignes.push(initLine);
  renderLignes();
</script>
</body>
</html>