# Droguerie POS & Inventory System

Application web de gestion de caisse (POS), de stock, d'achats, de fournisseurs, de ventes et de tableau de bord conçue pour une droguerie (entretien, peinture, plomberie, électricité et quincaillerie courante), avec prise en charge des quantités décimales (`DECIMAL(10,2)` pour les unités, mètres et kilogrammes).

## Démo en ligne

🔗 **Accès à la démo :** *Ajoutez ici l'URL de votre hébergement en ligne (ex. `https://droguerie-pos.42web.io/dashboard.php`)*

## Technologies utilisées

* **Backend :** PHP (PDO, transactions SQL, requêtes préparées, exceptions métier)
* **Base de données :** MySQL / MariaDB (`DECIMAL(10,2)` pour les montants et quantités, clés étrangères et contraintes)
* **Frontend :** HTML5, CSS3 (design conservé et adaptatif), JavaScript (Fetch API, gestion dynamique du panier et des entrées de stock)
* **Environnement local :** XAMPP / phpMyAdmin / MySQL Workbench

## Fonctionnalités principales

* **Point de vente / Caisse (`caisse.php`, `scan_produit.php`, `valider_vente.php`, `ajouter_produit.php`) :** scan ou saisie de code-barres, gestion des quantités décimales, ajout rapide d'un produit inconnu, validation transactionnelle sécurisée avec regroupement par produit et contrôle du stock.
* **Historique des ventes & Ticket (`ventes.php`, `ticket.php`) :** consultation des ventes, filtrage par date, impression d'un ticket de caisse (format reçu / impression navigateur) et annulation d'une vente avec remise automatique des quantités en stock.
* **Tableau de bord (`dashboard.php`) :** suivi du chiffre d'affaires et du bénéfice net (jour et mois, hors ventes annulées), calcul de marge et alertes de stock faible / rupture.
* **Produits & Stock (`produits.php`) :** gestion du catalogue, prix d'achat, prix de vente, quantités en stock, seuils d'alerte et filtrage.
* **Entrées de stock & Fournisseurs (`achats.php`, `ajouter_achat.php`, `fournisseurs.php`) :** enregistrement des réapprovisionnements avec mise à jour automatique du stock et du dernier prix d'achat, associés optionnellement à un fournisseur.
* **Export CSV (`export_csv.php`) :** export des produits/stock et des ventes au format CSV compatible Excel.

## Installation pas à pas

1. **Cloner ou copier le projet :**
   Placez le dossier du projet dans votre répertoire web local (par exemple `C:\xampp\htdocs\droguerie`).

2. **Importer la base de données :**
   * Ouvrez **phpMyAdmin** ou **MySQL Workbench** sur votre serveur MySQL/MariaDB.
   * Exécutez le fichier `database.sql` pour créer la base `droguerie_db` et ses tables (ou exécutez le script de migration si votre base existait déjà).

3. **Configurer la connexion à la base de données :**
   * Copiez `config/db.example.php` vers `config/db.local.php` (ce fichier est ignoré par Git via `.gitignore`).
   * Renseignez vos identifiants locaux (`host`, `port` — ex. `3307` sous XAMPP —, `dbname`, `user`, `pass`).

4. **Lancer l'application :**
   * Démarrez Apache et MySQL dans XAMPP.
   * Ouvrez `http://localhost/droguerie/caisse.php` ou `http://localhost/droguerie/dashboard.php` dans votre navigateur.

### Compte de démo

* **Mode démonstration libre :** L'application est accessible directement sur les pages de caisse, ventes, tableau de bord, produits, achats et fournisseurs sans blocage de connexion.
* **Table `utilisateurs` :** Prévue dans `database.sql` (`role` : `admin` / `vendeur`) pour une future gestion des comptes et permissions.

## Structure du projet

```text
droguerie/
├── config/
│   ├── db.php
│   ├── db.example.php
│   └── db.local.php        # Ignoré par Git (identifiants locaux)
├── includes/
│   └── layout.php
├── screenshots/
│   ├── achats.png
│   ├── caisse.png
│   ├── dashboard.png
│   └── produits.png
├── src/
│   └── Exceptions/
│       └── VenteException.php
├── wireframes/
│   └── index.html
├── .gitignore
├── achats.php
├── ajouter_achat.php
├── ajouter_produit.php
├── caisse.php
├── dashboard.php
├── database.sql
├── export_csv.php
├── fournisseurs.php
├── produits.php
├── README.md
├── scan_produit.php
├── ticket.php
├── valider_vente.php
└── ventes.php

```
## Aperçu de l'application

### Point de vente (Caisse)
![Caisse POS](screenshots\caisse.png)

### Tableau de bord
![Tableau de bord](screenshots/dashboard.png)

### Produits & Stock
![Produits & Stock](screenshots/produits.png)

### Entrées de stock
![Entrées de stock](screenshots/achats.png)