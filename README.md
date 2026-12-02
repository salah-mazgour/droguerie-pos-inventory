# Droguerie POS & Inventory System

Application web de gestion de caisse (POS), de stock, d'achats et de tableau de bord conçue pour une droguerie (entretien de la maison, bricolage léger, peinture et quincaillerie courante).

## Fonctionnalités principales

* **Tableau de bord (`dashboard.php`)** : suivi des ventes, des bénéfices, du stock et des alertes de stock faible.
* **Point de vente / Caisse (`caisse.php`, `valider_vente.php`, `scan_produit.php`)** : enregistrement des ventes et mise à jour automatique du stock.
* **Gestion des produits (`produits.php`, `ajouter_produit.php`)** : ajout et suivi des articles, prix d'achat, prix de vente, stock et seuils d'alerte.
* **Entrées de stock (`achats.php`, `ajouter_achat.php`)** : enregistrement des réapprovisionnements et mise à jour des quantités disponibles.

## Structure du projet

```text
droguerie/
├── config/
│   └── db.php
├── includes/
│   └── layout.php
├── screenshots/
│   ├── achats.png
│   ├── caisse.png
│   ├── dashboard.png
│   └── produits.png
├── wireframes/
│   └── index.html
├── .gitignore
├── achats.php
├── ajouter_achat.php
├── ajouter_produit.php
├── caisse.php
├── dashboard.php
├── database.sql
├── produits.php
├── README.md
├── scan_produit.php
└── valider_vente.php
```

## Aperçu de l'application

### Point de vente (Caisse)
![Caisse POS](screenshots/caisse.png)

### Tableau de bord
![Tableau de bord](screenshots/dashboard.png)

### Produits & Stock
![Produits & Stock](screenshots/produits.png)

### Entrées de stock
![Entrées de stock](screenshots/achats.png)