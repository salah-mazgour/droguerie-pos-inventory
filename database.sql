CREATE DATABASE IF NOT EXISTS `droguerie_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `droguerie_db`;

CREATE TABLE IF NOT EXISTS `utilisateurs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `mot_de_passe_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'vendeur') NOT NULL DEFAULT 'vendeur',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_utilisateurs_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `fournisseurs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(150) NOT NULL,
  `telephone` VARCHAR(30) DEFAULT NULL,
  `adresse` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_fournisseurs_nom` (`nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nom` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_nom` (`nom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `produits` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code_barres` VARCHAR(100) DEFAULT NULL,
  `nom` VARCHAR(150) NOT NULL,
  `categorie_id` INT UNSIGNED DEFAULT NULL,
  `prix_achat_actuel` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `prix_vente` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `quantite_stock` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `seuil_alerte` DECIMAL(10, 2) NOT NULL DEFAULT 5.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_produits_code_barres` (`code_barres`),
  KEY `idx_produits_nom` (`nom`),
  KEY `idx_produits_categorie` (`categorie_id`),
  CONSTRAINT `chk_produits_prix_achat` CHECK (`prix_achat_actuel` >= 0.00),
  CONSTRAINT `chk_produits_prix_vente` CHECK (`prix_vente` >= 0.00),
  CONSTRAINT `chk_produits_stock` CHECK (`quantite_stock` >= 0.00),
  CONSTRAINT `chk_produits_seuil` CHECK (`seuil_alerte` >= 0.00),
  CONSTRAINT `fk_produits_categorie`
    FOREIGN KEY (`categorie_id`) REFERENCES `categories` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ventes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `utilisateur_id` INT UNSIGNED DEFAULT NULL,
  `date_vente` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `total_vente` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `benefice_total` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `statut` ENUM('validee', 'annulee') NOT NULL DEFAULT 'validee',
  PRIMARY KEY (`id`),
  KEY `idx_ventes_date` (`date_vente`),
  KEY `idx_ventes_utilisateur` (`utilisateur_id`),
  CONSTRAINT `chk_ventes_total` CHECK (`total_vente` >= 0.00),
  CONSTRAINT `fk_ventes_utilisateur`
    FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateurs` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `details_ventes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vente_id` INT UNSIGNED NOT NULL,
  `produit_id` INT UNSIGNED NOT NULL,
  `quantite` DECIMAL(10, 2) NOT NULL,
  `prix_vente_unitaire` DECIMAL(10, 2) NOT NULL,
  `prix_achat_unitaire` DECIMAL(10, 2) NOT NULL,
  `benefice_ligne` DECIMAL(10, 2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_details_ventes_vente` (`vente_id`),
  KEY `idx_details_ventes_produit` (`produit_id`),
  CONSTRAINT `chk_details_ventes_qte` CHECK (`quantite` > 0.00),
  CONSTRAINT `chk_details_ventes_prix_vente` CHECK (`prix_vente_unitaire` >= 0.00),
  CONSTRAINT `chk_details_ventes_prix_achat` CHECK (`prix_achat_unitaire` >= 0.00),
  CONSTRAINT `fk_details_ventes_vente`
    FOREIGN KEY (`vente_id`) REFERENCES `ventes` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_details_ventes_produit`
    FOREIGN KEY (`produit_id`) REFERENCES `produits` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `achats` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fournisseur_id` INT UNSIGNED DEFAULT NULL,
  `date_achat` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `total_achat` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_achats_date` (`date_achat`),
  KEY `idx_achats_fournisseur` (`fournisseur_id`),
  CONSTRAINT `chk_achats_total` CHECK (`total_achat` >= 0.00),
  CONSTRAINT `fk_achats_fournisseur`
    FOREIGN KEY (`fournisseur_id`) REFERENCES `fournisseurs` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `details_achats` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `achat_id` INT UNSIGNED NOT NULL,
  `produit_id` INT UNSIGNED NOT NULL,
  `quantite` DECIMAL(10, 2) NOT NULL,
  `prix_achat_unitaire` DECIMAL(10, 2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_details_achats_achat` (`achat_id`),
  KEY `idx_details_achats_produit` (`produit_id`),
  CONSTRAINT `chk_details_achats_qte` CHECK (`quantite` > 0.00),
  CONSTRAINT `chk_details_achats_prix` CHECK (`prix_achat_unitaire` >= 0.00),
  CONSTRAINT `fk_details_achats_achat`
    FOREIGN KEY (`achat_id`) REFERENCES `achats` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_details_achats_produit`
    FOREIGN KEY (`produit_id`) REFERENCES `produits` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;