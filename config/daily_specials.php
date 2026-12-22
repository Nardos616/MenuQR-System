<?php
// ============================================================
// MenuQR - Daily Specials Helper Functions
// Automatically ensures the `daily_specials` table exists so
// admins can schedule everyday specials without manual setup.
// ============================================================

if (!defined('MENUQR_DB_LOADED')) {
    require_once __DIR__ . '/database.php';
    define('MENUQR_DB_LOADED', true);
}

/**
 * Create the daily_specials table if it does not already exist.
 */
function ensureDailySpecialsTable(PDO $pdo): void {
    static $ready = false;
    if ($ready) {
        return;
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS daily_specials (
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
          COLLATE=utf8mb4_unicode_ci"
    );

    $ready = true;
}

/**
 * Validate a YYYY-MM-DD date string; falls back to today if invalid.
 */
function normalizeSpecialDate(?string $input): string {
    $date = trim((string)$input);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        [$y, $m, $d] = array_map('intval', explode('-', $date));
        if (checkdate($m, $d, $y)) {
            return $date;
        }
    }
    return date('Y-m-d');
}

/**
 * Fetch all specials scheduled for a specific date.
 */
function getSpecialsForDate(PDO $pdo, string $date, bool $onlyActive = false): array {
    ensureDailySpecialsTable($pdo);

    $activeClause = $onlyActive ? 'AND ds.is_active = 1 AND m.availability = 1' : '';
    $stmt = $pdo->prepare(
        "SELECT ds.id,
                ds.menu_item_id,
                ds.special_date,
                ds.special_price,
                ds.badge_label,
                ds.note,
                ds.is_active,
                ds.created_at,
                m.food_name,
                m.description,
                m.price AS regular_price,
                m.image,
                m.availability,
                c.category_name
         FROM daily_specials ds
         INNER JOIN menu_items m ON m.id = ds.menu_item_id
         INNER JOIN categories c ON c.id = m.category_id
         WHERE ds.special_date = ?
           $activeClause
         ORDER BY ds.is_active DESC, ds.id DESC"
    );
    $stmt->execute([$date]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Fetch summary counts for upcoming & recent dates (for planning overview).
 */
function getSpecialsDateSummary(PDO $pdo, int $limit = 14): array {
    ensureDailySpecialsTable($pdo);

    $stmt = $pdo->prepare(
        "SELECT ds.special_date,
                COUNT(*) AS total_count,
                SUM(ds.is_active = 1) AS active_count
         FROM daily_specials ds
         GROUP BY ds.special_date
         ORDER BY ds.special_date DESC
         LIMIT ?"
    );
    $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
