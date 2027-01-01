<?php

function getPopularItems(PDO $pdo, int $limit = 6, array $excludeIds = []): array
{
    $excludeSql = '';
    if (!empty($excludeIds)) {
        $placeholders = implode(',', array_fill(0, count($excludeIds), '?'));
        $excludeSql   = "AND m.id NOT IN ($placeholders)";
    }

    $sql = "SELECT
                m.id,
                m.food_name,
                m.description,
                m.price,
                m.image,
                m.category_id,
                c.category_name,
                COUNT(oi.id) AS order_count
            FROM menu_items m
            JOIN categories c ON c.id = m.category_id
            LEFT JOIN order_items oi ON oi.menu_item_id = m.id
            LEFT JOIN orders o ON o.id = oi.order_id
                AND o.status NOT IN ('cancelled')
            WHERE m.availability = 1
            $excludeSql
            GROUP BY m.id
            ORDER BY order_count DESC, m.created_at DESC
            LIMIT ?";

    $params = array_merge($excludeIds, [$limit]);
    $stmt   = $pdo->prepare($sql);

    foreach ($params as $i => $val) {
        $stmt->bindValue($i + 1, (int) $val, PDO::PARAM_INT);
    }

    $stmt->execute();
    return $stmt->fetchAll();
}

function getPersonalRecommendations(PDO $pdo, int $userId, int $limit = 6): array
{
    $results = [];
    $seenIds = [];

    $reorderStmt = $pdo->prepare(
        "SELECT
             m.id,
             m.food_name,
             m.description,
             m.price,
             m.image,
             m.category_id,
             c.category_name,
             SUM(oi.quantity) AS order_count,
             'reorder' AS rec_reason
         FROM order_items oi
         JOIN orders o   ON o.id = oi.order_id
         JOIN menu_items m ON m.id = oi.menu_item_id
         JOIN categories c ON c.id = m.category_id
         WHERE o.user_id = ?
           AND o.status NOT IN ('cancelled')
           AND m.availability = 1
           AND o.created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
         GROUP BY m.id
         ORDER BY order_count DESC
         LIMIT ?"
    );
    $reorderStmt->execute([$userId, $limit]);
    $reorders = $reorderStmt->fetchAll();

    foreach ($reorders as $row) {
        $results[]     = $row;
        $seenIds[]     = (int) $row['id'];
        if (count($results) >= $limit) return $results;
    }

    $catStmt = $pdo->prepare(
        "SELECT m.category_id, COUNT(*) AS cat_count
         FROM order_items oi
         JOIN orders o   ON o.id = oi.order_id
         JOIN menu_items m ON m.id = oi.menu_item_id
         WHERE o.user_id = ?
           AND o.status NOT IN ('cancelled')
         GROUP BY m.category_id
         ORDER BY cat_count DESC
         LIMIT 3"
    );
    $catStmt->execute([$userId]);
    $topCats = array_column($catStmt->fetchAll(), 'category_id');

    if (!empty($topCats)) {

        $ordered = $pdo->prepare(
            "SELECT DISTINCT oi.menu_item_id
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             WHERE o.user_id = ? AND o.status NOT IN ('cancelled')"
        );
        $ordered->execute([$userId]);
        $alreadyOrdered = array_column($ordered->fetchAll(), 'menu_item_id');

        $exclude = array_unique(array_merge($seenIds, $alreadyOrdered));

        $catPlaceholders     = implode(',', array_fill(0, count($topCats), '?'));
        $excludePlaceholders = !empty($exclude)
            ? 'AND m.id NOT IN (' . implode(',', array_fill(0, count($exclude), '?')) . ')'
            : '';

        $needed = $limit - count($results);

        $crossSellStmt = $pdo->prepare(
            "SELECT
                 m.id,
                 m.food_name,
                 m.description,
                 m.price,
                 m.image,
                 m.category_id,
                 c.category_name,
                 COUNT(oi2.id) AS order_count,
                 'you_may_like' AS rec_reason
             FROM menu_items m
             JOIN categories c ON c.id = m.category_id
             LEFT JOIN order_items oi2 ON oi2.menu_item_id = m.id
             LEFT JOIN orders o2 ON o2.id = oi2.order_id AND o2.status NOT IN ('cancelled')
             WHERE m.availability = 1
               AND m.category_id IN ($catPlaceholders)
               $excludePlaceholders
             GROUP BY m.id
             ORDER BY order_count DESC, m.created_at DESC
             LIMIT ?"
        );

        $params = array_merge($topCats, $exclude, [$needed]);
        foreach ($params as $i => $val) {
            $crossSellStmt->bindValue($i + 1, (int) $val, PDO::PARAM_INT);
        }
        $crossSellStmt->execute();
        $crossSells = $crossSellStmt->fetchAll();

        foreach ($crossSells as $row) {
            $results[] = $row;
            $seenIds[] = (int) $row['id'];
            if (count($results) >= $limit) return $results;
        }
    }

    if (count($results) < $limit) {
        $popular = getPopularItems($pdo, $limit - count($results), $seenIds);
        foreach ($popular as $row) {
            $row['rec_reason'] = 'popular';
            $results[]         = $row;
        }
    }

    return $results;
}

function recReasonLabel(string $reason): string
{
    return match ($reason) {
        'reorder'      => '🔁 Order Again',
        'you_may_like' => '✨ You May Like',
        default        => '🔥 Popular',
    };
}
