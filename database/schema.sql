-- ============================================================================
-- Ecowatshap — Schéma de production (MySQL / MariaDB)
-- Encodage : utf8mb4 / utf8mb4_unicode_ci (support émojis & accents)
-- Note : Créez et sélectionnez d'abord la base avant d'importer ce fichier.
-- ============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. Table users (vendeurs)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Table shops (vitrines vendeurs)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS shops (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  owner_id BIGINT UNSIGNED NOT NULL,
  slug VARCHAR(120) NOT NULL,
  name VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  category VARCHAR(100) NOT NULL DEFAULT 'Mode & Vêtements',
  city VARCHAR(100) NOT NULL DEFAULT 'Conakry',
  email VARCHAR(190) NOT NULL DEFAULT '',
  logo_url VARCHAR(500) NOT NULL DEFAULT '',
  banner_url VARCHAR(500) NOT NULL DEFAULT '',
  whatsapp_number VARCHAR(30) NOT NULL,
  country_code ENUM('+224', '+221', '+225') NOT NULL DEFAULT '+224',
  currency ENUM('GNF', 'FCFA', 'EUR', 'USD') NOT NULL DEFAULT 'GNF',
  is_verified TINYINT(1) NOT NULL DEFAULT 0,
  is_public TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_shops_owner (owner_id),
  UNIQUE KEY uq_shops_slug (slug),
  KEY idx_shops_public_category (is_public, category),
  KEY idx_shops_public_city (is_public, city),
  KEY idx_shops_verified (is_public, is_verified),
  CONSTRAINT fk_shops_owner
    FOREIGN KEY (owner_id) REFERENCES users (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Table products (catalogue produits par boutique)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  shop_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(14, 2) UNSIGNED NOT NULL DEFAULT 0.00,
  category VARCHAR(100) NOT NULL DEFAULT 'Général',
  image_url VARCHAR(500) NOT NULL DEFAULT '',
  in_stock TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_products_shop_stock_created (shop_id, in_stock, created_at),
  KEY idx_products_category (category),
  CONSTRAINT fk_products_shop
    FOREIGN KEY (shop_id) REFERENCES shops (id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- Migration d'une base EXISTANTE latin1 -> utf8mb4 (exécuter une seule fois) :
-- ----------------------------------------------------------------------------
-- ALTER DATABASE `votre_base` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- ALTER TABLE users    CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- ALTER TABLE shops    CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- ALTER TABLE products CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- ============================================================================
