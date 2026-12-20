-- Créer et sélectionner d’abord la base dans MySQL ou phpMyAdmin.

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  privacy_consent_at TIMESTAMP NULL DEFAULT NULL,
  privacy_policy_version VARCHAR(20) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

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
  country_code VARCHAR(8) NOT NULL DEFAULT '+224',
  currency ENUM('GNF', 'FCFA', 'EUR', 'USD') NOT NULL DEFAULT 'GNF',
  is_verified TINYINT(1) NOT NULL DEFAULT 0,
  is_public TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_shops_owner (owner_id),
  UNIQUE KEY uq_shops_slug (slug),
  KEY idx_shops_public_category (is_public, category),
  KEY idx_shops_city (city),
  CONSTRAINT fk_shops_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  shop_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(12, 2) UNSIGNED NOT NULL,
  category VARCHAR(100) NOT NULL DEFAULT 'Général',
  image_url VARCHAR(500) NOT NULL DEFAULT '',
  in_stock TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_products_shop_stock (shop_id, in_stock),
  KEY idx_products_category (category),
  CONSTRAINT fk_products_shop FOREIGN KEY (shop_id) REFERENCES shops (id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO users (id, name, email, password_hash) VALUES
(1, 'Aïcha Diallo', 'aicha@ecowatshap.com', '$2y$12$NYwAELqRRKnL/No1Fm5RxeUA.Te61Bbc0q1n25/GGsSXUgBH2AQTG'),
(2, 'Dakar Tech', 'tech@ecowatshap.com', '$2y$12$NYwAELqRRKnL/No1Fm5RxeUA.Te61Bbc0q1n25/GGsSXUgBH2AQTG'),
(3, 'Abidjan Saveurs', 'saveurs@ecowatshap.com', '$2y$12$NYwAELqRRKnL/No1Fm5RxeUA.Te61Bbc0q1n25/GGsSXUgBH2AQTG'),
(4, 'Kaloum Glow', 'glow@ecowatshap.com', '$2y$12$NYwAELqRRKnL/No1Fm5RxeUA.Te61Bbc0q1n25/GGsSXUgBH2AQTG')
ON DUPLICATE KEY UPDATE email = VALUES(email);

INSERT INTO shops
(id, owner_id, slug, name, description, category, city, email, logo_url, banner_url, whatsapp_number, country_code, currency, is_verified, is_public)
VALUES
(1, 1, 'chez-aicha', 'Chez Aïcha Mode & Beauté', 'Boutique tendance à Conakry : sacs élégants, robes wax modernes, parfums et accessoires. Commandez directement sur WhatsApp.', 'Mode & Vêtements', 'Conakry', 'aicha@ecowatshap.com', 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&w=300&q=80', 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=1400&q=80', '622112233', '+224', 'GNF', 1, 1),
(2, 2, 'dakar-tech-store', 'Dakar Tech Store', 'Accessoires smartphones, montres connectées et écouteurs sans fil avec paiement à la livraison à Dakar.', 'Électronique', 'Dakar', 'tech@ecowatshap.com', 'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?auto=format&fit=crop&w=300&q=80', 'https://images.unsplash.com/photo-1519389950473-47ba0277781c?auto=format&fit=crop&w=1400&q=80', '771234567', '+221', 'FCFA', 1, 1),
(3, 3, 'abidjan-saveurs-bio', 'Abidjan Saveurs & Épices', 'Produits du terroir ivoirien, jus naturels, miel pur et épices artisanales.', 'Alimentation', 'Abidjan', 'saveurs@ecowatshap.com', 'https://images.unsplash.com/photo-1542838132-92c53300491e?auto=format&fit=crop&w=300&q=80', 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=1400&q=80', '0708091011', '+225', 'FCFA', 1, 1),
(4, 4, 'kaloum-glow-cosmetiques', 'Kaloum Glow Cosmétiques', 'Soins naturels au beurre de karité, huiles capillaires et routines visage.', 'Cosmétiques', 'Conakry', 'glow@ecowatshap.com', 'https://images.unsplash.com/photo-1522335789203-aabd1fc54bc9?auto=format&fit=crop&w=300&q=80', 'https://images.unsplash.com/photo-1596462502278-27bfdc403348?auto=format&fit=crop&w=1400&q=80', '628445566', '+224', 'GNF', 0, 1)
ON DUPLICATE KEY UPDATE slug = VALUES(slug);

INSERT INTO products (id, shop_id, name, description, price, category, image_url, in_stock) VALUES
(1, 1, 'Sac à main Cuir Élégance', 'Sac bandoulière finition dorée, parfait pour vos sorties et événements.', 350000, 'Mode & Accessoires', 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?auto=format&fit=crop&w=800&q=80', 1),
(2, 1, 'Robe Wax Royale Chic', 'Coupe cintrée moderne en tissu wax 100 % coton haute qualité.', 420000, 'Mode & Accessoires', 'https://images.unsplash.com/photo-1539008835657-9e8e9680c956?auto=format&fit=crop&w=800&q=80', 1),
(3, 1, 'Coffret Parfum Oud Intense 100 ml', 'Tenue longue durée aux notes boisées et ambrées.', 280000, 'Beauté & Soins', 'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=800&q=80', 1),
(4, 1, 'Sneakers Confort Blanc', 'Semelle souple ultra légère, pointures disponibles du 37 au 42.', 390000, 'Chaussures', 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=800&q=80', 1),
(5, 1, 'Sérum Éclat Vitamine C', 'Illumine le teint et hydrate intensément au quotidien.', 165000, 'Beauté & Soins', 'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?auto=format&fit=crop&w=800&q=80', 0),
(6, 1, 'Lunettes de Soleil Polarisées', 'Protection UV400 avec étui rigide offert.', 120000, 'Mode & Accessoires', 'https://images.unsplash.com/photo-1511499767150-a48a237f0083?auto=format&fit=crop&w=800&q=80', 1),
(7, 2, 'Écouteurs Sans Fil Pro ANC', 'Réduction active du bruit, autonomie 24 h avec boîtier de charge.', 25000, 'Électronique', 'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?auto=format&fit=crop&w=800&q=80', 1),
(8, 2, 'Montre Connectée Sport AMOLED', 'Étanche IP68, appels Bluetooth et suivi cardiaque.', 35000, 'Électronique', 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=800&q=80', 1),
(9, 3, 'Pack 3 Jus Bissap & Gingembre (1 L)', 'Boissons artisanales sans conservateurs, préparées le jour même.', 4500, 'Alimentation', 'https://images.unsplash.com/photo-1544145945-f90425340c7e?auto=format&fit=crop&w=800&q=80', 1),
(10, 3, 'Miel Pur de Savane (500 g)', 'Récolte artisanale 100 % naturelle en pot en verre.', 6000, 'Alimentation', 'https://images.unsplash.com/photo-1587049352846-4a222e784d38?auto=format&fit=crop&w=800&q=80', 1),
(11, 4, 'Beurre de Karité Fouetté Vanille', 'Hydratation profonde peau et cheveux, pot 250 g.', 95000, 'Beauté & Soins', 'https://images.unsplash.com/photo-1608248597279-f99d160bfcbc?auto=format&fit=crop&w=800&q=80', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);
