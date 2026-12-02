CREATE DATABASE IF NOT EXISTS droguerie_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE droguerie_db;

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code_barres VARCHAR(100) UNIQUE NULL,
    nom VARCHAR(150) NOT NULL,
    categorie_id INT NULL,
    prix_achat_actuel DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    prix_vente DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    quantite_stock INT NOT NULL DEFAULT 0,
    seuil_alerte INT NOT NULL DEFAULT 5,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE ventes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date_vente DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total_vente DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    benefice_total DECIMAL(10, 2) NOT NULL DEFAULT 0.00
);

CREATE TABLE details_ventes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vente_id INT NOT NULL,
    produit_id INT NOT NULL,
    quantite INT NOT NULL,
    prix_vente_unitaire DECIMAL(10, 2) NOT NULL,
    prix_achat_unitaire DECIMAL(10, 2) NOT NULL,
    benefice_ligne DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (vente_id) REFERENCES ventes(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id)
);

CREATE TABLE achats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date_achat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total_achat DECIMAL(10, 2) NOT NULL DEFAULT 0.00
);

CREATE TABLE details_achats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    achat_id INT NOT NULL,
    produit_id INT NOT NULL,
    quantite INT NOT NULL,
    prix_achat_unitaire DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (achat_id) REFERENCES achats(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id)
);

-- profit et total ventes du jour
SELECT 
    COALESCE(SUM(total_vente), 0) AS total_ventes_jour,
    COALESCE(SUM(benefice_total), 0) AS benefice_jour
FROM ventes
WHERE DATE(date_vente) = CURDATE();