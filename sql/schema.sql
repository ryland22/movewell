-- Movewell database schema (MySQL 5.7+ / MariaDB 10.3+)
-- Import with:  mysql -u USER -p DATABASE < sql/schema.sql

SET NAMES utf8mb4;

-- Newsletter list
CREATE TABLE IF NOT EXISTS subscribers (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(255) NOT NULL,
  first_name    VARCHAR(100) NULL,
  status        ENUM('subscribed','unsubscribed') NOT NULL DEFAULT 'subscribed',
  source        VARCHAR(50) NOT NULL DEFAULT 'website',
  ip_address    VARCHAR(45) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_subscribers_email (email),
  KEY idx_subscribers_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Site accounts: admins (Nicole, Michael) and paying members
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(255) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  first_name    VARCHAR(100) NULL,
  last_name     VARCHAR(100) NULL,
  role          ENUM('admin','member') NOT NULL DEFAULT 'member',
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- In-person workshops (upcoming and past)
CREATE TABLE IF NOT EXISTS workshops (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title         VARCHAR(200) NOT NULL,
  summary       VARCHAR(500) NULL,
  starts_at     DATETIME NOT NULL,
  location      VARCHAR(200) NULL,
  price_cents   INT UNSIGNED NULL,
  capacity      INT UNSIGNED NULL,
  booking_url   VARCHAR(500) NULL,
  image_path    VARCHAR(255) NULL,
  is_published  TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_workshops_starts (starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Online courses (sold later)
CREATE TABLE IF NOT EXISTS courses (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug          VARCHAR(100) NOT NULL,
  title         VARCHAR(200) NOT NULL,
  summary       VARCHAR(500) NULL,
  price_cents   INT UNSIGNED NULL,
  status        ENUM('draft','coming_soon','live') NOT NULL DEFAULT 'coming_soon',
  sort_order    INT NOT NULL DEFAULT 0,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_courses_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Which member can see which course
CREATE TABLE IF NOT EXISTS course_access (
  user_id       INT UNSIGNED NOT NULL,
  course_id     INT UNSIGNED NOT NULL,
  granted_by    ENUM('purchase','admin') NOT NULL DEFAULT 'admin',
  granted_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at    DATETIME NULL,
  PRIMARY KEY (user_id, course_id),
  CONSTRAINT fk_access_user   FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
  CONSTRAINT fk_access_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Payments (filled in by the payment provider integration, e.g. Stripe, later)
CREATE TABLE IF NOT EXISTS orders (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id           INT UNSIGNED NULL,
  course_id         INT UNSIGNED NULL,
  workshop_id       INT UNSIGNED NULL,
  amount_cents      INT UNSIGNED NOT NULL,
  currency          CHAR(3) NOT NULL DEFAULT 'USD',
  provider          VARCHAR(30) NOT NULL DEFAULT 'stripe',
  provider_ref      VARCHAR(255) NULL,
  status            ENUM('pending','paid','refunded','failed') NOT NULL DEFAULT 'pending',
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_orders_user (user_id),
  CONSTRAINT fk_orders_user     FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE SET NULL,
  CONSTRAINT fk_orders_course   FOREIGN KEY (course_id)   REFERENCES courses(id)   ON DELETE SET NULL,
  CONSTRAINT fk_orders_workshop FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Starter courses shown on the homepage
INSERT IGNORE INTO courses (slug, title, summary, status, sort_order) VALUES
  ('return-to-strength',      'Return to Strength',      'Ease back into exercise with a simple, steady plan.', 'coming_soon', 1),
  ('design-your-own-workout', 'Design Your Own Workout', 'Build a plan that fits you.',                         'coming_soon', 2),
  ('moving-after-injury',     'Moving After Injury',     'Careful progressions to rebuild trust in your body.', 'coming_soon', 3);
