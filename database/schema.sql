-- ============================================================
-- MenuQR - Digital Restaurant Menu System
-- Database : qr_menu
-- ============================================================

-- ------------------------------------------------------------
-- Table: users
-- Registered customer accounts.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    full_name    VARCHAR(100)  NOT NULL,
    email        VARCHAR(100)  NOT NULL,
    password     VARCHAR(255)  NOT NULL,
    created_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

USE qr_menu;

-- ------------------------------------------------------------
-- Table: admins
-- Stores administrator accounts for the back-office panel.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    username    VARCHAR(50)     NOT NULL,
    email       VARCHAR(100)    NOT NULL,
    password    VARCHAR(255)    NOT NULL,          -- store a hashed value (e.g. bcrypt)
    created_at  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table: categories
-- Groups menu items into logical sections (e.g. Starters,
-- Mains, Drinks, Desserts).
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    category_name   VARCHAR(100)    NOT NULL,
    description     TEXT,
    created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table: menu_items
-- Individual dishes / drinks offered by the restaurant.
-- Each item belongs to one category.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS menu_items (
    id              INT UNSIGNED        NOT NULL AUTO_INCREMENT,
    category_id     INT UNSIGNED        NOT NULL,
    food_name       VARCHAR(150)        NOT NULL,
    description     TEXT,
    price           DECIMAL(10, 2)      NOT NULL,
    image           VARCHAR(255),                 -- relative path or filename of the uploaded image
    availability    TINYINT(1)          NOT NULL DEFAULT 1,  -- 1 = available, 0 = unavailable
    created_at      TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    CONSTRAINT fk_menu_items_category
        FOREIGN KEY (category_id)
        REFERENCES categories (id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Table: daily_specials
-- Admin-managed everyday specials linked to menu items.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS daily_specials (
    id             INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    menu_item_id   INT UNSIGNED    NOT NULL,
    special_date   DATE            NOT NULL,
    special_price  DECIMAL(10, 2)  NULL DEFAULT NULL,
    badge_label    VARCHAR(40)     NOT NULL DEFAULT 'Today''s Special',
    note           VARCHAR(255)    NULL DEFAULT NULL,
    is_active      TINYINT(1)      NOT NULL DEFAULT 1,
    created_at     TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_daily_special_item_date (menu_item_id, special_date),
    KEY idx_daily_special_date_active (special_date, is_active),
    CONSTRAINT fk_daily_specials_menu_item
        FOREIGN KEY (menu_item_id)
        REFERENCES menu_items (id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;
