-- ============================================================
--  CheapSMM Bot — MySQL baza tuzilmasi
--  Muallif / Manba: @SardorbekJumayev (Telegram)
--  Manbasiz (@SardorbekJumayev ko'rsatilmagan holda) tarqatish taqiqlanadi.
-- ============================================================
--  ODATDA BU FAYL KERAK EMAS: setup.php / install.php jadvallarni o'zi yaratadi.
--  Faqat avtomatik o'rnatish ishlamasa — phpMyAdmin → bazani tanlang → Import → shu fayl.
--  Keyin baribir install.php?secret=... ni oching (webhook va namuna ma'lumotlar uchun).

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  uid INT AUTO_INCREMENT PRIMARY KEY, tg_id BIGINT NOT NULL UNIQUE,
  name VARCHAR(255) DEFAULT '', username VARCHAR(64) DEFAULT '', lang VARCHAR(2) DEFAULT '', phone VARCHAR(32) DEFAULT '',
  balance DECIMAL(15,2) NOT NULL DEFAULT 0, deposited DECIMAL(15,2) NOT NULL DEFAULT 0,
  referrer BIGINT DEFAULT NULL, ref_count INT NOT NULL DEFAULT 0, ref_paid TINYINT NOT NULL DEFAULT 0,
  banned TINYINT NOT NULL DEFAULT 0, step VARCHAR(64) DEFAULT '', data TEXT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) AUTO_INCREMENT=10000 ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS settings (k VARCHAR(64) PRIMARY KEY, v TEXT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS buttons (bkey VARCHAR(64) PRIMARY KEY, text_uz VARCHAR(255) DEFAULT '', text_ru VARCHAR(255) DEFAULT '', text_en VARCHAR(255) DEFAULT '', icon VARCHAR(16) DEFAULT '', style VARCHAR(16) DEFAULT '', emoji_id VARCHAR(32) DEFAULT '') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS texts (tkey VARCHAR(64) NOT NULL, lang VARCHAR(2) NOT NULL, body TEXT, PRIMARY KEY (tkey, lang)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS channels (
  id INT AUTO_INCREMENT PRIMARY KEY, chat_id VARCHAR(64) DEFAULT '', name VARCHAR(255) NOT NULL, url VARCHAR(255) DEFAULT '',
  check_sub TINYINT DEFAULT 1, active TINYINT DEFAULT 1, joined_count INT DEFAULT 0, icon VARCHAR(16) DEFAULT '', style VARCHAR(16) DEFAULT '', emoji_id VARCHAR(32) DEFAULT '', sort INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS join_requests (chat_id VARCHAR(64) NOT NULL, user_id BIGINT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (chat_id, user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sections (
  id INT AUTO_INCREMENT PRIMARY KEY, parent_id INT NOT NULL DEFAULT 0, name VARCHAR(255) NOT NULL,
  icon VARCHAR(16) DEFAULT '', style VARCHAR(16) DEFAULT '', emoji_id VARCHAR(32) DEFAULT '', sort INT DEFAULT 0, active TINYINT DEFAULT 1, INDEX(parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS providers (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL, url VARCHAR(500) NOT NULL DEFAULT '', api_key VARCHAR(255) DEFAULT '',
  usd_rate DECIMAL(15,4) DEFAULT 12800, markup DECIMAL(8,2) DEFAULT 30, active TINYINT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS provider_cache (provider_id INT PRIMARY KEY, data MEDIUMTEXT, updated_at DATETIME) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS services (
  id INT AUTO_INCREMENT PRIMARY KEY, section_id INT NOT NULL, name VARCHAR(255) NOT NULL,
  api_id INT NOT NULL DEFAULT 0, provider_id VARCHAR(32) DEFAULT '', api_rate DECIMAL(15,6) DEFAULT 0, auto_price TINYINT DEFAULT 1,
  price DECIMAL(15,2) NOT NULL DEFAULT 0, min INT NOT NULL DEFAULT 10, max INT NOT NULL DEFAULT 10000,
  refill VARCHAR(255) DEFAULT '', cancel_txt VARCHAR(255) DEFAULT '', avg_time VARCHAR(255) DEFAULT '', description TEXT,
  icon VARCHAR(16) DEFAULT '', style VARCHAR(16) DEFAULT '', emoji_id VARCHAR(32) DEFAULT '', sort INT DEFAULT 0, active TINYINT DEFAULT 1, INDEX(section_id), INDEX(api_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id BIGINT NOT NULL, service_id INT NOT NULL, service_name VARCHAR(255) DEFAULT '',
  api_id INT NOT NULL DEFAULT 0, provider_order VARCHAR(64) DEFAULT '', link TEXT, quantity INT NOT NULL,
  price DECIMAL(15,2) NOT NULL, status VARCHAR(32) DEFAULT 'Pending', remains INT DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX(user_id), INDEX(status)
) AUTO_INCREMENT=1000 ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pay_methods (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL, type VARCHAR(16) DEFAULT 'manual', info TEXT, rate DECIMAL(15,2) DEFAULT 0,
  icon VARCHAR(16) DEFAULT '', style VARCHAR(16) DEFAULT '', emoji_id VARCHAR(32) DEFAULT '', sort INT DEFAULT 0, active TINYINT DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id BIGINT NOT NULL, method VARCHAR(255) DEFAULT '', amount DECIMAL(15,2) NOT NULL,
  status VARCHAR(16) DEFAULT 'pending', created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX(user_id), INDEX(status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS links (
  id INT AUTO_INCREMENT PRIMARY KEY, place VARCHAR(16) NOT NULL DEFAULT 'support', name VARCHAR(255) NOT NULL,
  url VARCHAR(500) DEFAULT '', body TEXT, icon VARCHAR(16) DEFAULT '', style VARCHAR(16) DEFAULT '', emoji_id VARCHAR(32) DEFAULT '', sort INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS num_servers (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL, icon VARCHAR(16) DEFAULT '', style VARCHAR(16) DEFAULT '', emoji_id VARCHAR(32) DEFAULT '', sort INT DEFAULT 0, active TINYINT DEFAULT 1) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS num_products (
  id INT AUTO_INCREMENT PRIMARY KEY, server_id INT NOT NULL, name VARCHAR(255) NOT NULL, price DECIMAL(15,2) NOT NULL DEFAULT 0,
  icon VARCHAR(16) DEFAULT '', style VARCHAR(16) DEFAULT '', emoji_id VARCHAR(32) DEFAULT '', sort INT DEFAULT 0, active TINYINT DEFAULT 1, INDEX(server_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS num_stock (
  id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, content TEXT NOT NULL,
  sold_to BIGINT DEFAULT NULL, price DECIMAL(15,2) DEFAULT 0, sold_at DATETIME DEFAULT NULL, INDEX(product_id), INDEX(sold_to)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS savdolar_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  merchant_order_id VARCHAR(64) NOT NULL UNIQUE,
  user_id BIGINT NOT NULL,
  product_id INT NOT NULL,
  product_title VARCHAR(255) DEFAULT '',
  delivery_type VARCHAR(32) DEFAULT '',
  quote_id VARCHAR(64) NOT NULL,
  quoted_price_uzs INT NOT NULL DEFAULT 0,
  accepted_price_uzs INT NOT NULL DEFAULT 0,
  idempotency_key VARCHAR(64) NOT NULL UNIQUE,
  order_request_json TEXT NOT NULL,
  savdolar_order_id VARCHAR(64) DEFAULT '',
  status VARCHAR(32) NOT NULL DEFAULT 'intent',
  charged TINYINT NOT NULL DEFAULT 0,
  refunded TINYINT NOT NULL DEFAULT 0,
  user_debited TINYINT NOT NULL DEFAULT 0,
  user_refunded TINYINT NOT NULL DEFAULT 0,
  delivery_available TINYINT NOT NULL DEFAULT 0,
  activation_sent TINYINT NOT NULL DEFAULT 0,
  activation_identifier VARCHAR(255) DEFAULT '',
  last_error TEXT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX(user_id),
  INDEX(savdolar_order_id),
  INDEX(status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Muallif: @SardorbekJumayev | CheapSMM Bot
