<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/layout.php';

renderHead('Caisse');
renderNav('caisse');
?>
<main class="shell">
  <div class="ph">
    <div>
      <h1>Caisse &amp; Scan Code-Barres</h1>
      <p>Scannez un code-barres avec la douchette ou saisissez-le puis appuyez sur Entrée (quantités décimales supportées, ex. 1.50 m ou kg).</p>
    </div>
  </div>

  <div class="pos">
    <section>
      <form id="scanForm" class="scan">
        <input type="text" id="codeInput" placeholder="Scanner ou saisir un code-barres…" autofocus autocomplete="off">
        <button type="submit" class="btn primary sm">Ajouter</button>
      </form>

      <p id="message" class="msg-bar" role="status">Prêt pour le scan.</p>

      <div class="card">
        <table>
          <thead>
            <tr>
              <th>Article</th>
              <th class="num">Prix vente</th>
              <th>Quantité</th>
              <th class="num">Sous-total</th>
              <th class="num">Action</th>
            </tr>
          </thead>
          <tbody id="panierBody">
            <tr><td colspan="5"><div class="empty" style="margin:0">Le panier est vide. Scannez un produit.</div></td></tr>
          </tbody>
        </table>
      </div>

      <div id="nouveauProduitBox">
        <h3 style="margin:0 0 6px;">Produit introuvable — Ajout rapide</h3>
        <p class="muted" style="margin:0 0 10px;">Enregistrez ce produit pour l'ajouter directement au panier.</p>
        <form id="ajoutProduitForm">
          <div class="grid-form">
            <div class="field">
              <label for="newCodeBarres">Code-barres</label>
              <input type="text" id="newCodeBarres" class="inp mono" readonly>
            </div>
            <div class="field">
              <label for="newNom">Nom du produit</label>
              <input type="text" id="newNom" class="inp" required>
            </div>
            <div class="field">
              <label for="newPrixAchat">Prix d'achat (DH)</label>
              <input type="number" step="0.01" min="0" id="newPrixAchat" class="inp" required>
            </div>
            <div class="field">
              <label for="newPrixVente">Prix de vente (DH)</label>
              <input type="number" step="0.01" min="0.01" id="newPrixVente" class="inp" required>
            </div>
            <div class="field">
              <label for="newQuantite">Quantité initiale en stock</label>
              <input type="number" step="0.01" min="0" id="newQuantite" class="inp" value="1" required>
            </div>
          </div>
          <div style="display:flex;gap:10px;flex-wrap:wrap">
            <button type="submit" class="btn primary">Enregistrer et ajouter au panier</button>
            <button type="button" id="annulerAjoutBtn" class="btn ghost">Annuler</button>
          </div>
        </form>
      </div>
    </section>

    <aside class="card summary">
      <div class="row"><span>Quantité totale</span><strong id="totalArticles">0.00</strong></div>
      <div class="total">
        <small>Total à payer</small>
        <strong><span id="totalPanier">0.00</span> DH</strong>
      </div>
      <button id="validerBtn" type="button" class="btn validate">Valider la vente</button>
      <button id="viderBtn" type="button" class="btn ghost">Vider le panier</button>
    </aside>
  </div>
</main>

<script>
  const form = document.getElementById("scanForm");
  const codeInput = document.getElementById("codeInput");
  const messageEl = document.getElementById("message");
  const panierBody = document.getElementById("panierBody");
  const totalPanierEl = document.getElementById("totalPanier");
  const totalArticlesEl = document.getElementById("totalArticles");
  const validerBtn = document.getElementById("validerBtn");
  const viderBtn = document.getElementById("viderBtn");

  const nouveauProduitBox = document.getElementById("nouveauProduitBox");
  const ajoutProduitForm = document.getElementById("ajoutProduitForm");
  const annulerAjoutBtn = document.getElementById("annulerAjoutBtn");

  const newCodeBarres = document.getElementById("newCodeBarres");
  const newNom = document.getElementById("newNom");
  const newPrixAchat = document.getElementById("newPrixAchat");
  const newPrixVente = document.getElementById("newPrixVente");
  const newQuantite = document.getElementById("newQuantite");

  let panier = [];

  function arrondir2(val) {
    return Math.round((Number(val) || 0) * 100) / 100;
  }

  function formaterQte(qte) {
    const n = arrondir2(qte);
    return Number.isInteger(n) ? String(n) : n.toFixed(2);
  }

  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    const code = codeInput.value.trim();
    codeInput.value = "";

    if (!code) {
      codeInput.focus();
      return;
    }

    try {
      const res = await fetch("scan_produit.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ code_barres: code })
      });
      const data = await res.json();

      if (!data.found) {
        messageEl.textContent = "Code inconnu (" + code + ") : remplissez le formulaire d'ajout rapide.";
        newCodeBarres.value = code;
        newNom.value = "";
        newPrixAchat.value = "";
        newPrixVente.value = "";
        newQuantite.value = "1";
        nouveauProduitBox.style.display = "block";
        newNom.focus();
        return;
      }

      nouveauProduitBox.style.display = "none";
      messageEl.textContent = "Ajouté au panier : " + data.produit.nom;
      ajouterAuPanier(data.produit);
      afficherPanier();
      codeInput.focus();
    } catch (err) {
      messageEl.textContent = "Erreur de connexion au serveur.";
      codeInput.focus();
    }
  });

  function ajouterAuPanier(produit) {
    const existant = panier.find(item => Number(item.id) === Number(produit.id));
    if (existant) {
      existant.quantite = arrondir2(existant.quantite + 1);
    } else {
      panier.push({
        id: Number(produit.id),
        nom: produit.nom,
        prix_vente: arrondir2(produit.prix_vente),
        quantite: 1
      });
    }
  }

  function modifierQuantite(id, delta) {
    const item = panier.find(p => Number(p.id) === Number(id));
    if (!item) return;
    item.quantite = arrondir2(item.quantite + delta);
    if (item.quantite <= 0) {
      panier = panier.filter(p => Number(p.id) !== Number(id));
    }
    afficherPanier();
  }

  function definirQuantite(id, valeur) {
    const item = panier.find(p => Number(p.id) === Number(id));
    if (!item) return;
    const qte = arrondir2(valeur);
    if (qte <= 0) {
      panier = panier.filter(p => Number(p.id) !== Number(id));
    } else {
      item.quantite = qte;
    }
    afficherPanier();
  }

  function afficherPanier() {
    if (panier.length === 0) {
      panierBody.innerHTML = `<tr><td colspan="5"><div class="empty" style="margin:0">Le panier est vide. Scannez un produit.</div></td></tr>`;
      totalPanierEl.textContent = "0.00";
      totalArticlesEl.textContent = "0";
      return;
    }

    let total = 0;
    let nbArticles = 0;
    panierBody.innerHTML = "";

    panier.forEach(item => {
      const sousTotal = arrondir2(item.prix_vente * item.quantite);
      total = arrondir2(total + sousTotal);
      nbArticles = arrondir2(nbArticles + item.quantite);

      const tr = document.createElement("tr");
      tr.innerHTML = `
        <td><strong>${item.nom}</strong></td>
        <td class="num">${item.prix_vente.toFixed(2)} DH</td>
        <td>
          <div style="display:inline-flex;align-items:center;gap:4px;">
            <button type="button" class="btn sm ghost" onclick="modifierQuantite(${item.id}, -1)">−</button>
            <input type="number" step="0.01" min="0.01" class="inp" style="width:84px;height:32px;padding:0 6px;text-align:center;"
                   value="${item.quantite}" onchange="definirQuantite(${item.id}, this.value)">
            <button type="button" class="btn sm ghost" onclick="modifierQuantite(${item.id}, 1)">+</button>
          </div>
        </td>
        <td class="num"><strong>${sousTotal.toFixed(2)} DH</strong></td>
        <td class="num"><button type="button" class="btn sm ghost" onclick="definirQuantite(${item.id}, 0)">Retirer</button></td>
      `;
      panierBody.appendChild(tr);
    });

    totalPanierEl.textContent = total.toFixed(2);
    totalArticlesEl.textContent = formaterQte(nbArticles);
  }

  viderBtn.addEventListener("click", () => {
    panier = [];
    afficherPanier();
    messageEl.textContent = "Panier vidé.";
    codeInput.focus();
  });

  annulerAjoutBtn.addEventListener("click", () => {
    nouveauProduitBox.style.display = "none";
    messageEl.textContent = "Ajout annulé.";
    codeInput.focus();
  });

  ajoutProduitForm.addEventListener("submit", async (e) => {
    e.preventDefault();
    const payload = {
      code_barres: newCodeBarres.value.trim(),
      nom: newNom.value.trim(),
      prix_achat_actuel: parseFloat(newPrixAchat.value),
      prix_vente: parseFloat(newPrixVente.value),
      quantite_stock: parseFloat(newQuantite.value)
    };

    try {
      const res = await fetch("ajouter_produit.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
      });
      const data = await res.json();

      if (!data.success) {
        messageEl.textContent = "Erreur : " + data.message;
        return;
      }

      nouveauProduitBox.style.display = "none";
      messageEl.textContent = "Produit enregistré et ajouté : " + data.produit.nom;
      ajouterAuPanier(data.produit);
      afficherPanier();
      codeInput.focus();
    } catch (err) {
      messageEl.textContent = "Erreur de connexion au serveur.";
    }
  });

  validerBtn.addEventListener("click", async () => {
    if (panier.length === 0) {
      messageEl.textContent = "Ajoutez au moins un article avant de valider.";
      codeInput.focus();
      return;
    }

    try {
      const res = await fetch("valider_vente.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ panier })
      });
      const data = await res.json();

      if (!data.success) {
        messageEl.textContent = "Erreur : " + data.message;
        return;
      }

      panier = [];
      afficherPanier();
      messageEl.innerHTML = `Vente #${data.vente_id} validée | Total : ${Number(data.total_vente).toFixed(2)} DH | Bénéfice : ${Number(data.benefice_total).toFixed(2)} DH — <a href="ticket.php?id=${data.vente_id}" class="btn sm" style="margin-left:8px;">Imprimer le ticket</a>`;
      codeInput.focus();
    } catch (err) {
      messageEl.textContent = "Erreur de connexion au serveur.";
    }
  });

  document.addEventListener("click", (e) => {
    const isControl = ["INPUT", "BUTTON", "SELECT", "TEXTAREA"].includes(e.target.tagName);
    const inBox = nouveauProduitBox.contains(e.target);
    if (!isControl && !inBox && nouveauProduitBox.style.display !== "block") {
      codeInput.focus();
    }
  });
</script>
</body>
</html>