# Droguerie POS & Inventory System

Application web de point de vente (POS) et de gestion de stock pour droguerie, développée en **PHP**, **MySQL (PDO)**, **HTML/CSS** et **JavaScript**, exécutée sur un environnement local **XAMPP**.

## Fonctionnalités principales

- **Caisse (`caisse.php`)** : scan ou saisie de code-barres, gestion du panier, ajout rapide d'un produit inconnu et validation des ventes (`valider_vente.php`) avec mise à jour automatique du stock et calcul du bénéfice.
- **Tableau de bord (`dashboard.php`)** : suivi du chiffre d'affaires et du bénéfice (jour et mois), ainsi que des alertes de stock faible ou de rupture.
- **Produits (`produits.php`)** : consultation du catalogue, recherche, ajout et suppression de produits.
- **Entrées de stock (`achats.php`)** : enregistrement des arrivages (`ajouter_achat.php`) avec mise à jour automatique des quantités en stock et du prix d'achat.

## Structure du projet

```text
droguerie/
├── config/
│   └── db.php
├── includes/
│   └── layout.php
├── wireframes/
│   └── index.html
├── achats.php
├── ajouter_achat.php
├── ajouter_produit.php
├── caisse.php
├── dashboard.php
├── database.sql
├── produits.php
├── scan_produit.php
├── valider_vente.php
├── .gitignore
└── README.md

## Aperçu de l'application

### Point de vente (Caisse)
![Caisse POS](screenshots/caisse.png)

### Tableau de bord
![Tableau de bord](screenshots/dashboard.png)

### Produits & Stock
![Produits & Stock](screenshots/produits.png)

### Entrées de stock
![Entrées de stock](screenshots/achats.png)