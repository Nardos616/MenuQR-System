<?php
// ============================================================
// MenuQR - Customer Homepage — Split 3D Table Layout
// ============================================================

if (!defined('MENUQR_AUTH_LOADED')) {
    require_once __DIR__ . '/config/auth.php';
    define('MENUQR_AUTH_LOADED', true);
}
if (!defined('MENUQR_DB_LOADED')) {
    require_once __DIR__ . '/config/database.php';
    define('MENUQR_DB_LOADED', true);
}
require_once __DIR__ . '/config/recommendations.php';
require_once __DIR__ . '/config/daily_specials.php';

$todaySpecials = getSpecialsForDate($pdo, date('Y-m-d'), true);

$loggedIn = !empty($_SESSION['user_id']);
$userId   = $loggedIn ? (int)$_SESSION['user_id'] : 0;
$userName = $_SESSION['user_name'] ?? '';

// ── Scalable 3D Table Feed (fixed 8 seats per table set) ─────
define('MENUQR_TABLE_SLOTS', 8);

function menuItemIconKey(string $cat): string {
    $map = [
        'coffee' => 'cup', 'espresso' => 'cup', 'tea' => 'cup', 'macchiato' => 'cup', 'latte' => 'cup',
        'drink' => 'glass', 'juice' => 'glass', 'beverage' => 'glass', 'cocktail' => 'glass', 'wine' => 'glass', 'smoothie' => 'glass', 'soda' => 'glass',
        'burger' => 'burger', 'sandwich' => 'burger',
        'pizza' => 'pizza',
        'pasta' => 'bowl', 'soup' => 'bowl', 'salad' => 'bowl', 'rice' => 'bowl', 'noodle' => 'bowl',
        'dessert' => 'cake', 'cake' => 'cake', 'sweet' => 'cake', 'pastry' => 'cake',
    ];
    $lower = strtolower($cat);
    foreach ($map as $key => $iconKey) {
        if (str_contains($lower, $key)) return $iconKey;
    }
    return 'cloche';
}

function fetchTableSlice(PDO $pdo, int $categoryId, int $page, int $perPage, string $baseDir): array {
    $perPage = max(1, min(8, $perPage));
    $page    = max(1, $page);

    $where  = 'WHERE m.availability = 1';
    $params = [];
    if ($categoryId > 0) {
        $where   .= ' AND m.category_id = ?';
        $params[] = $categoryId;
    }

    // Total matching available items (supports hundreds/thousands smoothly)
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM menu_items m $where");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $totalPages = max(1, (int)ceil($total / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    // Prioritize items with photography, then popularity (non-cancelled orders), then newest
    $sql = "SELECT m.id, m.food_name, m.description, m.price, m.image, m.category_id,
                   c.category_name,
                   COUNT(oi.id) AS order_count
            FROM menu_items m
            JOIN categories c ON c.id = m.category_id
            LEFT JOIN order_items oi ON oi.menu_item_id = m.id
            LEFT JOIN orders o ON o.id = oi.order_id AND o.status <> 'cancelled'
            $where
            GROUP BY m.id, m.food_name, m.description, m.price, m.image, m.category_id, c.category_name, m.created_at
            ORDER BY (m.image IS NOT NULL AND m.image != '') DESC,
                     order_count DESC,
                     m.created_at DESC,
                     m.id DESC
            LIMIT ? OFFSET ?";

    $stmt = $pdo->prepare($sql);
    $idx  = 1;
    foreach ($params as $p) {
        $stmt->bindValue($idx++, (int)$p, PDO::PARAM_INT);
    }
    $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
    $stmt->bindValue($idx++, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $items = array_map(function($item) use ($baseDir) {
        $img    = $item['image'] ?? '';
        $hasImg = $img !== '' && file_exists($baseDir . '/uploads/menu/' . $img);
        $desc   = trim((string)($item['description'] ?? ''));
        return [
            'id'       => (int)$item['id'],
            'name'     => (string)$item['food_name'],
            'category' => (string)$item['category_name'],
            'catId'    => (int)$item['category_id'],
            'price'    => number_format((float)$item['price'], 2),
            'priceRaw' => (float)$item['price'],
            'desc'     => $desc,
            'img'      => $hasImg ? '/uploads/menu/' . rawurlencode($img) : '',
            'icon'     => menuItemIconKey((string)$item['category_name']),
        ];
    }, $rows);

    return [
        'items'       => $items,
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => $totalPages,
        'category_id' => $categoryId,
    ];
}

// Lightweight JSON feed for switching table categories / paginating sets
if (isset($_GET['ts_feed']) && $_GET['ts_feed'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    $reqCat  = isset($_GET['category']) ? max(0, (int)$_GET['category']) : 0;
    $reqPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    echo json_encode(
        fetchTableSlice($pdo, $reqCat, $reqPage, MENUQR_TABLE_SLOTS, __DIR__),
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    exit;
}

// ── Sections & initial curated table slice ─────────────────
$catStmt = $pdo->query(
    "SELECT c.id, c.category_name, COUNT(m.id) AS item_count
     FROM categories c
     INNER JOIN menu_items m ON m.category_id = c.id AND m.availability = 1
     GROUP BY c.id ORDER BY c.category_name ASC"
);
$categories = $catStmt->fetchAll();

$initialTableSlice = fetchTableSlice($pdo, 0, 1, MENUQR_TABLE_SLOTS, __DIR__);
$tableData         = $initialTableSlice['items'];
$totalMenuItems    = $initialTableSlice['total'];
$tableTotalPages   = $initialTableSlice['total_pages'];

if ($loggedIn) {
    $recommendedItems = getPersonalRecommendations($pdo, $userId, 8);
    $isPersonalised   = true;
} else {
    $recommendedItems = getPopularItems($pdo, 8);
    $isPersonalised   = false;
}
$shownIds     = array_column($recommendedItems, 'id');
$popularItems = getPopularItems($pdo, 8, $shownIds);

// Real average ratings per item (visible/non-hidden reviews)
$avgStmt = $pdo->query(
    "SELECT menu_item_id,
            ROUND(AVG(rating), 1) AS avg_rating,
            COUNT(*)              AS review_count
     FROM reviews
     WHERE is_hidden = 0
     GROUP BY menu_item_id"
);
$itemRatings = [];
foreach ($avgStmt->fetchAll() as $r) {
    $itemRatings[(int)$r['menu_item_id']] = $r;
}

// Items with customization groups (send to menu.php to customize before adding)
$custIdsStmt     = $pdo->query("SELECT DISTINCT menu_item_id FROM menu_item_customizations");
$customizableIds = array_map('intval', $custIdsStmt->fetchAll(PDO::FETCH_COLUMN));

$featuredStmt = $pdo->query(
    "SELECT m.id, m.food_name, m.description, m.price, m.image, m.category_id,
            c.category_name
     FROM menu_items m JOIN categories c ON c.id = m.category_id
     WHERE m.availability = 1
     ORDER BY m.created_at DESC, m.id DESC LIMIT 8"
);
$featuredItems = $featuredStmt->fetchAll();
$catIcons = ['🍔','🍕','🌮','🍜','🥗','🍣','🥩','🍰','🥤','☕','🍺','🍷'];

// Clean white dish card renderer matching the Popular Dishes design
function renderCard(array $item, string $baseDir, array $itemRatings = [], array $customizableIds = []): void {
    $id      = (int)$item['id'];
    $imgFile = $item['image'] ?? '';
    $hasImg  = $imgFile && file_exists($baseDir . '/uploads/menu/' . $imgFile);
    $rData   = $itemRatings[$id] ?? null;
    $avg     = ($rData && (float)$rData['avg_rating'] > 0) ? (float)$rData['avg_rating'] : 0;
    $isCust  = in_array($id, $customizableIds, true);
    $menuUrl = '/menu.php?search=' . rawurlencode($item['food_name']);
    ?>
    <article class="food-card dish-card food-card-clickable" onclick="window.location='<?= htmlspecialchars($menuUrl, ENT_QUOTES, 'UTF-8') ?>'">
        <div class="food-card-img-wrap dish-card-media">
            <?php if ($hasImg): ?>
                <img class="food-card-img dish-card-img"
                     src="/uploads/menu/<?= rawurlencode($imgFile) ?>"
                     alt="<?= htmlspecialchars($item['food_name'], ENT_QUOTES, 'UTF-8') ?>"
                     loading="lazy">
            <?php else: ?>
                <div class="food-card-placeholder dish-card-placeholder">
                    <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                </div>
            <?php endif; ?>
        </div>
        <div class="dish-card-content">
            <div class="dish-row-top">
                <h3 class="dish-card-name"><?= htmlspecialchars($item['food_name'], ENT_QUOTES, 'UTF-8') ?></h3>
                <?php if ($avg > 0): ?>
                    <span class="dish-rating" aria-label="Rated <?= number_format($avg, 1) ?> out of 5">
                        <span class="dish-rating-star" aria-hidden="true">★</span>
                        <span class="dish-rating-val"><?= number_format($avg, 1) ?></span>
                    </span>
                <?php endif; ?>
            </div>
            <div class="dish-row-bottom">
                <?php if ($isCust): ?>
                    <a href="<?= htmlspecialchars($menuUrl, ENT_QUOTES, 'UTF-8') ?>"
                       class="btn-add-cart dish-add-btn"
                       onclick="event.stopPropagation()">Add to Cart</a>
                <?php else: ?>
                    <button type="button"
                            class="btn-add-cart dish-add-btn"
                            onclick="event.stopPropagation(); quickAddToCart(this, <?= $id ?>)">Add to Cart</button>
                <?php endif; ?>
                <span class="dish-card-price">Birr <?= number_format((float)$item['price'], 2) ?></span>
            </div>
        </div>
    </article>
    <?php
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MenuQR – Scan. Order. Enjoy.</title>
    <meta name="description" content="Browse our digital menu, save favorites, and place orders online.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
</head>
<body>

<?php require_once __DIR__ . '/customer/includes/header.php'; ?>

<!-- =========================================================
     INTERACTIVE 3D DINING TABLE SHOWCASE
     Fixed 8-seat curated turntable + category/set paging
     + lifted 3D plate detail stage with description aside image
     ========================================================= -->
<?php if (!empty($tableData)):
    $firstItem  = $tableData[0];
    $firstTitle = $firstItem['name'];
    $commaPos   = strpos($firstTitle, ',');
    if ($commaPos !== false && $commaPos < strlen($firstTitle) - 1) {
        $firstTitleHtml = htmlspecialchars(substr($firstTitle, 0, $commaPos + 1), ENT_QUOTES, 'UTF-8')
            . ' <em>' . htmlspecialchars(trim(substr($firstTitle, $commaPos + 1)), ENT_QUOTES, 'UTF-8') . '</em>';
    } else {
        $firstTitleHtml = htmlspecialchars($firstTitle, ENT_QUOTES, 'UTF-8');
    }
    $firstHasDesc = $firstItem['desc'] !== '';
?>
<section class="ts-showcase" id="tsShowcase" aria-label="Interactive 3D menu showcase" data-mode="overview">

    <!-- Woven dark linen backdrop & warm studio lighting -->
    <div class="ts-backdrop" aria-hidden="true"></div>
    <div class="ts-vignette" aria-hidden="true"></div>

    <!-- OVERVIEW LEFT EDITORIAL COLUMN -->
    <div class="ts-left" id="tsLeft">
        <div class="ts-view-overview" id="tsOverviewView">

            <?php if (count($categories) > 1): ?>
            <div class="ts-cat-rail" id="tsCatRail" role="tablist" aria-label="Filter dishes on table">
                <button type="button" class="ts-cat-chip active" data-cat="0" role="tab" aria-selected="true">
                    All <span class="ts-chip-count"><?= (int)$totalMenuItems ?></span>
                </button>
                <?php foreach ($categories as $cat): ?>
                <button type="button" class="ts-cat-chip" data-cat="<?= (int)$cat['id'] ?>" role="tab" aria-selected="false">
                    <?= htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8') ?>
                    <span class="ts-chip-count"><?= (int)$cat['item_count'] ?></span>
                </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="ts-course-row">
                <span class="ts-course-text">
                    <span id="tsCourseLabel">Course <span id="tsCourseNum">1</span> of <span id="tsCourseTotal"><?= count($tableData) ?></span></span>
                </span>
                <div class="ts-progress" id="tsProgress" role="tablist" aria-label="Select dish">
                    <?php foreach ($tableData as $i => $ti): ?>
                        <button type="button"
                                class="ts-seg<?= $i === 0 ? ' active' : '' ?>"
                                data-idx="<?= $i ?>"
                                role="tab"
                                aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"
                                aria-label="View <?= htmlspecialchars($ti['name'], ENT_QUOTES, 'UTF-8') ?>"></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Table-set pager (auto-shown when matching items exceed 8) -->
            <div class="ts-set-pager" id="tsSetPager"<?= $tableTotalPages <= 1 ? ' hidden' : '' ?>>
                <button type="button" class="ts-pager-btn" id="tsSetPrevBtn" aria-label="Previous table set">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
                </button>
                <span class="ts-pager-label" id="tsSetLabel">Table 1 of <?= (int)$tableTotalPages ?> · <?= (int)$totalMenuItems ?> items</span>
                <button type="button" class="ts-pager-btn" id="tsSetNextBtn" aria-label="Next table set">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
                </button>
            </div>

            <div class="ts-dish-copy" id="tsOverviewCopy">
                <h1 class="ts-dish-name" id="tsDishName"><?= $firstTitleHtml ?></h1>
                <div class="ts-dish-cat" id="tsDishCat"><?= htmlspecialchars($firstItem['category'], ENT_QUOTES, 'UTF-8') ?></div>
                <p class="ts-dish-desc" id="tsDishDesc"<?= $firstHasDesc ? '' : ' hidden' ?>><?= $firstHasDesc ? htmlspecialchars($firstItem['desc'], ENT_QUOTES, 'UTF-8') : '' ?></p>
            </div>

            <div class="ts-overview-actions">
                <button type="button"
                        class="ts-toggle-pill"
                        id="tsAutoToggle"
                        aria-pressed="false"
                        title="Toggle automatic rotation">
                    <span class="ts-toggle-track"><span class="ts-toggle-thumb"></span></span>
                    <span class="ts-toggle-label">Auto-turn</span>
                </button>
                <button type="button" class="ts-btn-primary" id="tsInspectBtn">
                    Inspect &amp; Order
                </button>
                <span class="ts-price-inline" id="tsDishPrice">Birr <?= $firstItem['price'] ?></span>
            </div>

            <div class="ts-overview-footer">
                <div class="ts-hint-pill" id="tsHintPill" role="group" aria-label="Rotate table controls">
                    <button type="button" class="ts-step-btn" id="tsPrevBtn" aria-label="Previous dish" title="Previous dish">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
                    </button>
                    <span class="ts-hint-text">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4V1L8 5l4 4V6c3.31 0 6 2.69 6 6 0 1.01-.25 1.97-.7 2.8l1.46 1.46A7.93 7.93 0 0 0 20 12c0-4.42-3.58-8-8-8zm0 14c-3.31 0-6-2.69-6-6 0-1.01.25-1.97.7-2.8L5.24 7.74A7.93 7.93 0 0 0 4 12c0 4.42 3.58 8 8 8v3l4-4-4-4v3z"/></svg>
                        Scroll or drag the table to turn it
                    </span>
                    <button type="button" class="ts-step-btn" id="tsNextBtn" aria-label="Next dish" title="Next dish">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
                    </button>
                </div>
                <a class="ts-full-menu-link" id="tsFullMenuLink" href="/menu.php">
                    <?= $totalMenuItems > MENUQR_TABLE_SLOTS ? 'Search all ' . (int)$totalMenuItems . ' →' : 'Full Menu →' ?>
                </a>
            </div>
        </div>
    </div>

    <!-- 3D ROTATING WALNUT TABLE STAGE (recedes & blurs into DOF in Detail mode) -->
    <div class="ts-stage" id="tsStage">
        <div class="ts-camera-wrap" id="tsCameraWrap">
            <div class="ts-camera" id="tsCamera">
                <div class="ts-table-tilt" id="tsTableTilt">
                    <div class="ts-table" id="tsTable">
                        <div class="ts-table-shadow" aria-hidden="true"></div>
                        <div class="ts-table-bevel" aria-hidden="true"></div>
                        <div class="ts-wheel" id="tsWheel">
                            <div class="ts-wood-disc" aria-hidden="true">
                                <div class="ts-wood-planks"></div>
                                <div class="ts-wood-grain"></div>
                                <div class="ts-wood-grooves"></div>
                            </div>
                            <div class="ts-center-inlay" aria-hidden="true">
                                <div class="ts-brass-ring"></div>
                            </div>
                            <div class="ts-items" id="tsItems"></div>
                        </div>
                        <div class="ts-lighting" aria-hidden="true"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- DEDICATED 3D LIFTED DETAIL STAGE (dish image + description side-by-side) -->
    <div class="ts-detail-layer" id="tsDetailLayer" aria-hidden="true" role="dialog" aria-modal="false" aria-labelledby="tsDetailName">
        <div class="ts-detail-scrim" id="tsDetailScrim"></div>

        <div class="ts-detail-grid" id="tsDetailGrid">
            <!-- Aside editorial info & ordering panel -->
            <div class="ts-detail-info" id="tsDetailInfo">
                <div class="ts-detail-top">
                    <button type="button" class="ts-back-pill" id="tsBackBtn">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
                        Back to the table
                    </button>
                    <div class="ts-detail-nav">
                        <button type="button" class="ts-step-btn" id="tsDetailPrevBtn" aria-label="Previous dish" title="Previous dish">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
                        </button>
                        <button type="button" class="ts-step-btn" id="tsDetailNextBtn" aria-label="Next dish" title="Next dish">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
                        </button>
                    </div>
                </div>

                <div class="ts-course-row">
                    <span class="ts-course-text">Course <span id="tsDetailCourseNum">1</span> of <span id="tsDetailCourseTotal"><?= count($tableData) ?></span></span>
                    <div class="ts-progress" id="tsDetailProgress" aria-hidden="true">
                        <?php foreach ($tableData as $i => $ti): ?>
                            <button type="button" class="ts-seg<?= $i === 0 ? ' active' : '' ?>" data-idx="<?= $i ?>" tabindex="-1"></button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="ts-dish-copy" id="tsDetailCopy">
                    <h2 class="ts-dish-name ts-dish-name-detail" id="tsDetailName"><?= $firstTitleHtml ?></h2>
                    <div class="ts-pill-strip" id="tsDetailMeta">
                        <span class="ts-meta-pill" id="tsDetailCat"><?= htmlspecialchars($firstItem['category'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="ts-meta-pill ts-meta-price" id="tsDetailBasePrice">Birr <?= $firstItem['price'] ?></span>
                    </div>
                    <p class="ts-dish-desc ts-dish-desc-detail" id="tsDetailDesc"<?= $firstHasDesc ? '' : ' hidden' ?>><?= $firstHasDesc ? htmlspecialchars($firstItem['desc'], ENT_QUOTES, 'UTF-8') : '' ?></p>
                </div>

                <div class="ts-cust-area" id="tsCustArea"></div>

                <div class="ts-order-row">
                    <div class="ts-qty" aria-label="Quantity">
                        <button type="button" id="tsQtyDec" aria-label="Decrease quantity">−</button>
                        <span id="tsQtyVal">1</span>
                        <button type="button" id="tsQtyInc" aria-label="Increase quantity">+</button>
                    </div>
                    <button type="button" class="ts-btn-add" id="tsAddBtn">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 9h2V6h3V4h-3V1h-2v3H8v2h3v3zm-4 9c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2zM7.17 14.75L7.2 15H19v-2H8.52L7 5H2V7h3.4l2.17 7.75z"/></svg>
                        <span id="tsAddLabel">Add to Cart — Birr <?= $firstItem['price'] ?></span>
                    </button>
                </div>

                <div class="ts-feedback" id="tsFeedback" role="status" aria-live="polite"></div>

                <div class="ts-detail-footer">
                    <a class="ts-detail-link" id="tsViewFullLink" href="/menu.php?search=<?= rawurlencode($firstItem['name']) ?>">View full details →</a>
                    <?php if (!$loggedIn): ?>
                        <span class="ts-login-note">Sign in required to order</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Interactive 3D lifted ceramic dish pedestal -->
            <div class="ts-hero-stage" id="tsHeroStage">
                <div class="ts-hero-floor-shadow" id="tsHeroShadow" aria-hidden="true"></div>
                <div class="ts-hero-rotor" id="tsHeroRotor">
                    <div class="ts-hero-slab" id="tsHeroSlab">
                        <div class="ts-hero-rim-depth" aria-hidden="true"></div>
                        <div class="ts-hero-plate" id="tsHeroPlate"></div>
                        <div class="ts-hero-specular" id="tsHeroSpecular" aria-hidden="true"></div>
                    </div>
                </div>
                <div class="ts-hero-caption" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm0 18a8 8 0 1 1 8-8 8 8 0 0 1-8 8zm-1-13h2v6h-2zm0 8h2v2h-2z"/></svg>
                    Move cursor or drag to tilt plate in 3D
                </div>
            </div>
        </div>
    </div>

</section>

<?php else: ?>
<!-- Fallback when menu is empty -->
<section style="min-height:60vh;display:flex;align-items:center;justify-content:center;background:#ffffff;color:#111111;text-align:center;padding:3rem 1.5rem;">
    <div>
        <p style="font-size:3rem;margin-bottom:1rem">🍽️</p>
        <h2 style="font-size:1.6rem;font-weight:800;margin-bottom:.5rem">Menu coming soon</h2>
        <p style="color:#52525b">We're still adding items. <a href="/menu.php" style="color:#d98200;font-weight:700;">Check the menu →</a></p>
    </div>
</section>
<?php endif; ?>

<!-- =========================================================
     TODAY'S SPECIALS (Admin-managed daily featured dishes)
     ========================================================= -->
<?php if (!empty($todaySpecials)): ?>
<section class="dish-section">
    <h2 class="dish-section-title">Today's Specials</h2>
    <div class="dish-carousel-wrap" data-carousel>
        <button type="button" class="carousel-arrow carousel-arrow-prev" aria-label="Scroll left">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
        </button>
        <div class="dish-carousel">
            <?php foreach ($todaySpecials as $sp):
                $spId      = (int)$sp['menu_item_id'];
                $imgFile   = $sp['image'] ?? '';
                $hasImg    = $imgFile && file_exists(__DIR__ . '/uploads/menu/' . $imgFile);
                $regPrice  = (float)$sp['regular_price'];
                $specPrice = $sp['special_price'] !== null ? (float)$sp['special_price'] : $regPrice;
                $hasDisc   = $sp['special_price'] !== null && $specPrice < $regPrice;
                $rData     = $itemRatings[$spId] ?? null;
                $avg       = ($rData && (float)$rData['avg_rating'] > 0) ? (float)$rData['avg_rating'] : 0;
                $isCust    = in_array($spId, $customizableIds, true);
                $menuUrl   = '/menu.php?search=' . rawurlencode($sp['food_name']);
            ?>
            <article class="food-card dish-card food-card-clickable" onclick="window.location='<?= htmlspecialchars($menuUrl, ENT_QUOTES, 'UTF-8') ?>'">
                <div class="food-card-img-wrap dish-card-media">
                    <?php if ($hasImg): ?>
                        <img class="food-card-img dish-card-img"
                             src="/uploads/menu/<?= rawurlencode($imgFile) ?>"
                             alt="<?= htmlspecialchars($sp['food_name'], ENT_QUOTES, 'UTF-8') ?>"
                             loading="lazy">
                    <?php else: ?>
                        <div class="food-card-placeholder dish-card-placeholder">
                            <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                        </div>
                    <?php endif; ?>
                    <span class="dish-special-badge"><?= htmlspecialchars($sp['badge_label'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="dish-card-content">
                    <div>
                        <div class="dish-row-top">
                            <h3 class="dish-card-name"><?= htmlspecialchars($sp['food_name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <?php if ($avg > 0): ?>
                                <span class="dish-rating" aria-label="Rated <?= number_format($avg, 1) ?> out of 5">
                                    <span class="dish-rating-star" aria-hidden="true">★</span>
                                    <span class="dish-rating-val"><?= number_format($avg, 1) ?></span>
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($sp['note'])): ?>
                            <p class="dish-special-note"><?= htmlspecialchars($sp['note'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="dish-row-bottom">
                        <?php if ($isCust): ?>
                            <a href="<?= htmlspecialchars($menuUrl, ENT_QUOTES, 'UTF-8') ?>"
                               class="btn-add-cart dish-add-btn"
                               onclick="event.stopPropagation()">Add to Cart</a>
                        <?php else: ?>
                            <button type="button"
                                    class="btn-add-cart dish-add-btn"
                                    onclick="event.stopPropagation(); quickAddToCart(this, <?= $spId ?>)">Add to Cart</button>
                        <?php endif; ?>
                        <span class="dish-price-group">
                            <?php if ($hasDisc): ?>
                                <span class="dish-price-old">Birr <?= number_format($regPrice, 2) ?></span>
                            <?php endif; ?>
                            <span class="dish-card-price">Birr <?= number_format($specPrice, 2) ?></span>
                        </span>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <button type="button" class="carousel-arrow carousel-arrow-next" aria-label="Scroll right">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
        </button>
    </div>
</section>
<?php endif; ?>

<!-- =========================================================
     RECOMMENDED / POPULAR DISHES (Clean White Carousel)
     ========================================================= -->
<?php if (!empty($recommendedItems)): ?>
<section class="dish-section">
    <h2 class="dish-section-title">
        <?= $isPersonalised ? 'Recommended for You' : 'Popular Dishes' ?>
    </h2>
    <div class="dish-carousel-wrap" data-carousel>
        <button type="button" class="carousel-arrow carousel-arrow-prev" aria-label="Scroll left">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
        </button>
        <div class="dish-carousel">
            <?php foreach ($recommendedItems as $item): renderCard($item, __DIR__, $itemRatings, $customizableIds); endforeach; ?>
        </div>
        <button type="button" class="carousel-arrow carousel-arrow-next" aria-label="Scroll right">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
        </button>
    </div>
    <div class="dish-section-cta">
        <a href="/menu.php" class="btn-view-menu">
            View Menu
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg>
        </a>
    </div>
</section>
<?php endif; ?>

<?php if ($isPersonalised && !empty($popularItems)): ?>
<section class="dish-section dish-section-alt">
    <h2 class="dish-section-title">Popular Dishes</h2>
    <div class="dish-carousel-wrap" data-carousel>
        <button type="button" class="carousel-arrow carousel-arrow-prev" aria-label="Scroll left">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
        </button>
        <div class="dish-carousel">
            <?php foreach ($popularItems as $item): renderCard($item, __DIR__, $itemRatings, $customizableIds); endforeach; ?>
        </div>
        <button type="button" class="carousel-arrow carousel-arrow-next" aria-label="Scroll right">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
        </button>
    </div>
</section>
<?php endif; ?>

<!-- =========================================================
     FEATURED / NEWEST
     ========================================================= -->
<?php if (!empty($featuredItems)): ?>
<section class="dish-section">
    <h2 class="dish-section-title">New on the Menu</h2>
    <div class="dish-carousel-wrap" data-carousel>
        <button type="button" class="carousel-arrow carousel-arrow-prev" aria-label="Scroll left">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15.41 7.41 14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
        </button>
        <div class="dish-carousel">
            <?php foreach ($featuredItems as $item): renderCard($item, __DIR__, $itemRatings, $customizableIds); endforeach; ?>
        </div>
        <button type="button" class="carousel-arrow carousel-arrow-next" aria-label="Scroll right">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 6 8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
        </button>
    </div>
    <div class="dish-section-cta">
        <a href="/menu.php" class="btn-view-menu">
            View Menu
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg>
        </a>
    </div>
</section>
<?php endif; ?>

<!-- =========================================================
     CATEGORIES
     ========================================================= -->
<?php if (!empty($categories)): ?>
<section class="dish-section dish-section-alt">
    <h2 class="dish-section-title">Browse by Category</h2>
    <div class="cat-quick cat-quick-clean">
        <?php foreach ($categories as $i => $cat): ?>
        <a href="/menu.php?category=<?= (int)$cat['id'] ?>" class="cat-card">
            <div class="cat-card-icon"><?= $catIcons[$i % count($catIcons)] ?></div>
            <div class="cat-card-name"><?= e($cat['category_name']) ?></div>
            <div class="cat-card-count"><?= (int)$cat['item_count'] ?> item<?= $cat['item_count']!=1?'s':'' ?></div>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if (empty($recommendedItems) && empty($featuredItems)): ?>
<div class="section" style="text-align:center;padding:5rem 1.5rem;">
    <p style="font-size:3rem;margin-bottom:1rem">🍽️</p>
    <h3 style="font-size:1.3rem;font-weight:700;color:var(--text);margin-bottom:.5rem">Menu coming soon</h3>
    <p style="color:var(--text-sec)">We're still adding items. Check back shortly!</p>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/customer/includes/footer.php'; ?>

<!-- =========================================================
     INTERACTIVE 3D DINING TABLE JAVASCRIPT
     ========================================================= -->
<?php if (!empty($tableData)): ?>
<script>
(function() {
'use strict';

// ── Server-seeded configuration & initial slice (max 8 seats) ─
var INITIAL_ITEMS = <?= json_encode($tableData, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
var TABLE_SLOTS   = <?= (int)MENUQR_TABLE_SLOTS ?>;
var CSRF          = <?= json_encode(csrfToken()) ?>;
var LOGGED        = <?= $loggedIn ? 'true' : 'false' ?>;

var currentCatId  = 0;
var currentPage   = <?= (int)$initialTableSlice['page'] ?>;
var totalPages    = <?= (int)$initialTableSlice['total_pages'] ?>;
var totalItems    = <?= (int)$initialTableSlice['total'] ?>;
var ITEMS         = INITIAL_ITEMS.slice();
var N             = ITEMS.length;
if (N === 0) return;

var sliceCache    = {};
sliceCache['0:1'] = {
    items: ITEMS.slice(),
    total: totalItems,
    page: currentPage,
    total_pages: totalPages,
    category_id: 0
};

var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
var STEP_DEG = 360 / N;
var STEP_RAD = (2 * Math.PI) / N;

// ── DOM refs ─────────────────────────────────────────────────
var showcase        = document.getElementById('tsShowcase');
var stage           = document.getElementById('tsStage');
var cameraWrap      = document.getElementById('tsCameraWrap');
var camera          = document.getElementById('tsCamera');
var tableTilt       = document.getElementById('tsTableTilt');
var tableEl         = document.getElementById('tsTable');
var wheelEl         = document.getElementById('tsWheel');
var itemsEl         = document.getElementById('tsItems');

var catRail         = document.getElementById('tsCatRail');
var setPager        = document.getElementById('tsSetPager');
var setPrevBtn      = document.getElementById('tsSetPrevBtn');
var setNextBtn      = document.getElementById('tsSetNextBtn');
var setLabel        = document.getElementById('tsSetLabel');
var fullMenuLink    = document.getElementById('tsFullMenuLink');

var overviewCopy    = document.getElementById('tsOverviewCopy');
var elCourseNum     = document.getElementById('tsCourseNum');
var elCourseTotal   = document.getElementById('tsCourseTotal');
var progressWrap    = document.getElementById('tsProgress');
var elName          = document.getElementById('tsDishName');
var elCat           = document.getElementById('tsDishCat');
var elDesc          = document.getElementById('tsDishDesc');
var elPrice         = document.getElementById('tsDishPrice');

var detailLayer     = document.getElementById('tsDetailLayer');
var detailScrim     = document.getElementById('tsDetailScrim');
var detailCopy      = document.getElementById('tsDetailCopy');
var elDetailNum     = document.getElementById('tsDetailCourseNum');
var elDetailTotal   = document.getElementById('tsDetailCourseTotal');
var detailProgWrap  = document.getElementById('tsDetailProgress');
var elDetailName    = document.getElementById('tsDetailName');
var elDetailDesc    = document.getElementById('tsDetailDesc');
var elDetailCat     = document.getElementById('tsDetailCat');
var elDetailPrice   = document.getElementById('tsDetailBasePrice');
var custArea        = document.getElementById('tsCustArea');
var qtyValEl        = document.getElementById('tsQtyVal');
var addBtn          = document.getElementById('tsAddBtn');
var addLabel        = document.getElementById('tsAddLabel');
var feedbackEl      = document.getElementById('tsFeedback');
var viewFullLink    = document.getElementById('tsViewFullLink');

var heroStage       = document.getElementById('tsHeroStage');
var heroRotor       = document.getElementById('tsHeroRotor');
var heroSlab        = document.getElementById('tsHeroSlab');
var heroPlate       = document.getElementById('tsHeroPlate');
var heroShadow      = document.getElementById('tsHeroShadow');
var heroSpecular    = document.getElementById('tsHeroSpecular');

var inspectBtn      = document.getElementById('tsInspectBtn');
var backBtn         = document.getElementById('tsBackBtn');
var prevBtn         = document.getElementById('tsPrevBtn');
var nextBtn         = document.getElementById('tsNextBtn');
var detailPrevBtn   = document.getElementById('tsDetailPrevBtn');
var detailNextBtn   = document.getElementById('tsDetailNextBtn');
var autoToggleBtn   = document.getElementById('tsAutoToggle');
var qtyDecBtn       = document.getElementById('tsQtyDec');
var qtyIncBtn       = document.getElementById('tsQtyInc');

// ── State ────────────────────────────────────────────────────
var layout = {
    isMobile: false,
    stageW: 1280,
    stageH: 720,
    size: 860,
    ringR: 290,
    plateSize: 200,
    cx: 1100,
    cy: 360,
    activeAngleRad: Math.PI
};

var currentIndex     = 0;
var rotDeg           = 0;
var targetRotDeg     = 0;
var rafId            = null;
var isDetailOpen     = false;
var isTransitioning  = false;
var isDragging       = false;
var isHoverPlate     = false;
var loadingSlice     = false;
var pointerMoved     = 0;
var activePointerId  = null;
var pointerCaptured  = false;
var prevAngleDeg     = 0;
var angularVel       = 0;
var lastMoveTs       = 0;
var wheelTimer       = null;
var swapTimer        = null;
var heroSwapTimer    = null;
var closeTimer       = null;
var sliceReqSeq      = 0;

// Subtle table tilt (overview)
var tiltTargetX      = 0;
var tiltTargetY      = 0;
var tiltX            = 0;
var tiltY            = 0;
var tiltRaf          = null;

// Interactive 3D lifted plate tilt (detail)
var heroTiltTargetX  = 0;
var heroTiltTargetY  = 0;
var heroTiltX        = 0;
var heroTiltY        = 0;
var heroTiltRaf      = null;
var heroDragging     = false;
var heroDragStartX   = 0;
var heroDragStartY   = 0;
var heroDragBaseX    = 0;
var heroDragBaseY    = 0;

// Auto-turn
var autoEnabled      = false;
var autoTimer        = null;

var plateNodes       = [];
var uprightNodes     = [];
var progressBtns     = [];
var detailProgBtns   = [];

// Order & customization state
var custCache        = {};
var custGroups       = [];
var selectedOpts     = {};
var qty              = 1;
var custReqSeq       = 0;
var addBusy          = false;

// ── Engraved minimal SVG emblems for items without photos ────
var EMBLEM_SVGS = {
    cloche: '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"><path d="M12 41h40"/><path d="M16 41a16 16 0 0 1 32 0"/><path d="M32 21v4"/><circle cx="32" cy="18.5" r="2.5"/><path d="M10 46h44"/></svg>',
    cup:    '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"><path d="M16 25h25v11a12.5 12.5 0 0 1-25 0V25z"/><path d="M41 28h4a5 5 0 0 1 0 10h-4.5"/><path d="M14 49h30"/><path d="M23 19c0-2.5 2-2.5 2-5"/><path d="M31 19c0-2.5 2-2.5 2-5"/></svg>',
    glass:  '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15h22l-3 15a8 8 0 0 1-16 0l-3-15z"/><path d="M32 38v12"/><path d="M24 50h16"/><path d="M22.5 25h19"/></svg>',
    burger: '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"><path d="M14 29c0-9 8-14 18-14s18 5 18 14H14z"/><path d="M12 35c4 2 8-2 12 0s8-2 12 0 8-2 12 0 3 0 4-.5"/><path d="M15 41h34v4a4 4 0 0 1-4 4H19a4 4 0 0 1-4-4v-4z"/><path d="M25 22h.01M33 20h.01M39 23h.01"/></svg>',
    pizza:  '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"><path d="M32 13 50 47a38 38 0 0 1-36 0L32 13z"/><path d="M18.5 39a32 32 0 0 0 27 0"/><circle cx="29" cy="30" r="2.2"/><circle cx="37" cy="34" r="2.2"/><circle cx="27" cy="40" r="1.8"/></svg>',
    bowl:   '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"><path d="M12 31h40a20 20 0 0 1-40 0z"/><path d="M22 51h20"/><path d="M21 24c0-3 2-3 2-6"/><path d="M32 24c0-3 2-3 2-6"/><path d="M43 24c0-3 2-3 2-6"/></svg>',
    cake:   '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"><path d="M14 30h36v19H14z"/><path d="M14 37c4 3 8-3 12 0s8-3 12 0 8-3 12 0"/><path d="M32 15v8"/><circle cx="32" cy="13" r="2"/><path d="M10 49h44"/></svg>'
};

// ── Helpers ──────────────────────────────────────────────────
function esc(str) {
    var d = document.createElement('div');
    d.appendChild(document.createTextNode(String(str == null ? '' : str)));
    return d.innerHTML;
}

function formatTitleHtml(title) {
    var s = String(title || '');
    var idx = s.indexOf(',');
    if (idx !== -1 && idx < s.length - 1) {
        return esc(s.slice(0, idx + 1)) + ' <em>' + esc(s.slice(idx + 1).trim()) + '</em>';
    }
    return esc(s);
}

function formatBirr(num) {
    var n = Number(num) || 0;
    return 'Birr ' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function shortestDeltaDeg(fromDeg, toDeg) {
    return ((toDeg - fromDeg) % 360 + 540) % 360 - 180;
}

function createPlateContent(item, eager) {
    var wrap = document.createElement('div');
    wrap.className = 'ts-plate-media';

    if (item.img) {
        var img = document.createElement('img');
        img.src = item.img;
        img.alt = item.name;
        img.draggable = false;
        img.loading = eager ? 'eager' : 'lazy';
        wrap.appendChild(img);
    } else {
        var ph = document.createElement('div');
        ph.className = 'ts-emblem';
        ph.setAttribute('aria-hidden', 'true');
        ph.innerHTML = (EMBLEM_SVGS[item.icon] || EMBLEM_SVGS.cloche)
            + '<span class="ts-emblem-ring"></span>';
        wrap.appendChild(ph);
    }

    var glaze = document.createElement('span');
    glaze.className = 'ts-plate-glaze';
    glaze.setAttribute('aria-hidden', 'true');
    wrap.appendChild(glaze);
    return wrap;
}

// ── Layout & Turntable Geometry ──────────────────────────────
function calcLayout() {
    var W = showcase.clientWidth || window.innerWidth;
    var isMobile = W <= 900;
    var stageW = stage.clientWidth || W;
    var stageH = stage.clientHeight || (isMobile ? 310 : 720);

    var size, cx, cy, activeAngleRad, ringRatio, plateSize;

    if (!isMobile) {
        activeAngleRad = Math.PI; // 9 o'clock facing editorial copy
        size = Math.round(Math.max(540, Math.min(stageH * 1.32, stageW * 0.80, 1260)));
        cx = stageW > 1500 ? stageW * 0.81 : stageW * 0.87;
        cy = stageH * 0.50;
        ringRatio = 0.345;
    } else {
        activeAngleRad = -Math.PI / 2; // 12 o'clock rising from bottom
        size = Math.round(Math.max(360, Math.min(stageW * 1.32, 680)));
        cx = stageW * 0.50;
        cy = stageH + size * 0.16;
        ringRatio = 0.36;
    }

    var ringR = Math.round(size * ringRatio);
    var basePlate = Math.round(size * (isMobile ? 0.27 : 0.235));
    if (N >= 2) {
        var chord = 2 * ringR * Math.sin(Math.PI / N);
        plateSize = Math.round(Math.max(76, Math.min(basePlate, chord * 0.86)));
    } else {
        plateSize = Math.round(Math.max(120, Math.min(size * 0.34, 290)));
    }

    layout = {
        isMobile: isMobile,
        stageW: stageW,
        stageH: stageH,
        size: size,
        ringR: ringR,
        plateSize: plateSize,
        cx: cx,
        cy: cy,
        activeAngleRad: activeAngleRad
    };
}

function applyLayout() {
    var s = layout.size;
    cameraWrap.style.width  = s + 'px';
    cameraWrap.style.height = s + 'px';
    cameraWrap.style.left   = Math.round(layout.cx - s / 2) + 'px';
    cameraWrap.style.top    = Math.round(layout.cy - s / 2) + 'px';

    tableEl.style.width  = s + 'px';
    tableEl.style.height = s + 'px';

    positionPlates();
    applyWheelRotation(rotDeg);
    applyTableTilt();
}

function rebuildProgressBars() {
    var ovHtml = '';
    var dtHtml = '';
    ITEMS.forEach(function(item, i) {
        var act = i === currentIndex;
        ovHtml += '<button type="button" class="ts-seg' + (act ? ' active' : '') + '"'
            + ' data-idx="' + i + '" role="tab" aria-selected="' + (act ? 'true' : 'false') + '"'
            + ' aria-label="View ' + esc(item.name) + '"></button>';
        dtHtml += '<button type="button" class="ts-seg' + (act ? ' active' : '') + '"'
            + ' data-idx="' + i + '" tabindex="-1"></button>';
    });
    if (progressWrap) progressWrap.innerHTML = ovHtml;
    if (detailProgWrap) detailProgWrap.innerHTML = dtHtml;

    progressBtns = progressWrap ? Array.prototype.slice.call(progressWrap.querySelectorAll('.ts-seg')) : [];
    detailProgBtns = detailProgWrap ? Array.prototype.slice.call(detailProgWrap.querySelectorAll('.ts-seg')) : [];

    progressBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            goToIndex(parseInt(btn.dataset.idx, 10));
        });
    });
    detailProgBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            goToIndex(parseInt(btn.dataset.idx, 10), { animateHeroSwap: isDetailOpen });
        });
    });
}

function buildPlates() {
    itemsEl.innerHTML = '';
    plateNodes = [];
    uprightNodes = [];

    ITEMS.forEach(function(item, i) {
        var slot = document.createElement('button');
        slot.type = 'button';
        slot.className = 'ts-item' + (i === currentIndex ? ' active' : '');
        slot.dataset.index = String(i);
        slot.style.setProperty('--deal-delay', (i * 42) + 'ms');
        slot.setAttribute('aria-label', 'Inspect ' + item.name + ' in 3D');

        var shadow = document.createElement('div');
        shadow.className = 'ts-plate-shadow';
        shadow.setAttribute('aria-hidden', 'true');

        var ao = document.createElement('div');
        ao.className = 'ts-plate-ao';
        ao.setAttribute('aria-hidden', 'true');

        var upright = document.createElement('div');
        upright.className = 'ts-plate-upright';

        var plate = document.createElement('div');
        plate.className = 'ts-plate';
        plate.appendChild(createPlateContent(item, i < 4));

        var label = document.createElement('span');
        label.className = 'ts-plate-label';
        label.textContent = item.name;

        upright.appendChild(shadow);
        upright.appendChild(ao);
        upright.appendChild(plate);
        upright.appendChild(label);
        slot.appendChild(upright);
        itemsEl.appendChild(slot);

        slot.addEventListener('pointerenter', function() { isHoverPlate = true; });
        slot.addEventListener('pointerleave', function() { isHoverPlate = false; });
        slot.addEventListener('click', function(e) {
            e.stopPropagation();
            if (pointerMoved > 8) return;
            openDetail(i, slot);
        });

        plateNodes.push(slot);
        uprightNodes.push(upright);
    });
}

function positionPlates() {
    var center = layout.size / 2;
    var r = layout.ringR;
    var ps = layout.plateSize;

    plateNodes.forEach(function(slot, i) {
        var angle = layout.activeAngleRad + (N === 1 ? 0 : i * STEP_RAD);
        var x = center + r * Math.cos(angle) - ps / 2;
        var y = center + r * Math.sin(angle) - ps / 2;
        slot.style.width  = ps + 'px';
        slot.style.height = ps + 'px';
        slot.style.left   = x.toFixed(1) + 'px';
        slot.style.top    = y.toFixed(1) + 'px';
    });
}

function applyWheelRotation(deg) {
    wheelEl.style.transform = 'rotate(' + deg.toFixed(3) + 'deg)';
    var counter = 'rotate(' + (-deg).toFixed(3) + 'deg)';
    for (var i = 0; i < uprightNodes.length; i++) {
        uprightNodes[i].style.transform = counter;
    }
}

function applyTableTilt() {
    if (layout.isMobile || isDetailOpen || prefersReduced) {
        tableTilt.style.transform = 'rotateX(0deg) rotateY(0deg)';
    } else {
        tableTilt.style.transform =
            'rotateX(' + (6.5 + tiltY).toFixed(2) + 'deg) rotateY(' + (-3.5 + tiltX).toFixed(2) + 'deg)';
    }
}

// ── Smooth Rotation & Snapping ───────────────────────────────
function nearestIndex(deg) {
    if (N <= 1) return 0;
    var norm = ((-deg % 360) + 360) % 360;
    return Math.round(norm / STEP_DEG) % N;
}

function animateRotationTo(target, instant) {
    cancelAnimationFrame(rafId);
    rafId = null;

    if (instant || prefersReduced) {
        rotDeg = target;
        applyWheelRotation(rotDeg);
        return;
    }

    (function tick() {
        var diff = target - rotDeg;
        if (Math.abs(diff) < 0.06) {
            rotDeg = target;
            applyWheelRotation(rotDeg);
            rafId = null;
            return;
        }
        rotDeg += diff * 0.115;
        applyWheelRotation(rotDeg);
        rafId = requestAnimationFrame(tick);
    })();
}

function goToIndex(idx, opts) {
    opts = opts || {};
    var normalized = ((idx % N) + N) % N;
    var desired = N === 1 ? 0 : -(normalized * STEP_DEG);
    var delta = shortestDeltaDeg(rotDeg, desired);
    targetRotDeg = rotDeg + delta;

    animateRotationTo(targetRotDeg, !!opts.instant);
    setActiveDish(normalized, {
        forceRefresh: !!opts.forceDetailRefresh,
        animateHeroSwap: !!opts.animateHeroSwap
    });
}

function applyDescription(el, text) {
    if (!el) return;
    var clean = String(text || '').trim();
    if (clean) {
        el.textContent = clean;
        el.hidden = false;
    } else {
        el.textContent = '';
        el.hidden = true;
    }
}

function populateHeroPlate(item) {
    if (!heroPlate) return;
    heroPlate.innerHTML = '';
    heroPlate.appendChild(createPlateContent(item, true));
}

function setActiveDish(idx, opts) {
    opts = opts || {};
    var changed = idx !== currentIndex;
    currentIndex = idx;

    plateNodes.forEach(function(el, i) {
        el.classList.toggle('active', i === idx);
    });
    progressBtns.forEach(function(btn, i) {
        var act = i === idx;
        btn.classList.toggle('active', act);
        btn.setAttribute('aria-selected', act ? 'true' : 'false');
    });
    detailProgBtns.forEach(function(btn, i) {
        btn.classList.toggle('active', i === idx);
    });

    if (!changed && !opts.forceRefresh) return;

    var item = ITEMS[idx];
    clearTimeout(swapTimer);

    var applyText = function() {
        if (elCourseNum) elCourseNum.textContent = String(idx + 1);
        if (elCourseTotal) elCourseTotal.textContent = String(N);
        if (elName) elName.innerHTML = formatTitleHtml(item.name);
        if (elCat) elCat.textContent = item.category;
        applyDescription(elDesc, item.desc);
        if (elPrice) elPrice.textContent = 'Birr ' + item.price;

        if (elDetailNum) elDetailNum.textContent = String(idx + 1);
        if (elDetailTotal) elDetailTotal.textContent = String(N);
        if (elDetailName) elDetailName.innerHTML = formatTitleHtml(item.name);
        if (elDetailCat) elDetailCat.textContent = item.category;
        if (elDetailPrice) elDetailPrice.textContent = 'Birr ' + item.price;
        applyDescription(elDetailDesc, item.desc);
        if (viewFullLink) viewFullLink.href = '/menu.php?search=' + encodeURIComponent(item.name);

        overviewCopy.classList.remove('is-swapping');
        detailCopy.classList.remove('is-swapping');
    };

    if (prefersReduced || !changed) {
        applyText();
    } else {
        overviewCopy.classList.add('is-swapping');
        detailCopy.classList.add('is-swapping');
        swapTimer = setTimeout(applyText, 180);
    }

    if (isDetailOpen) {
        resetOrderState();
        loadCustomizations(idx);

        if (opts.animateHeroSwap && !prefersReduced && changed) {
            clearTimeout(heroSwapTimer);
            heroRotor.classList.add('is-swapping');
            heroSwapTimer = setTimeout(function() {
                populateHeroPlate(item);
                resetHeroTilt();
                heroRotor.classList.remove('is-swapping');
            }, 220);
        } else {
            populateHeroPlate(item);
        }
    }
}

// ── Scalable Category Filter & Table Set Pagination ──────────
function updatePagerUI() {
    if (setPager) {
        setPager.hidden = totalPages <= 1;
        if (setLabel) {
            setLabel.textContent = 'Table ' + currentPage + ' of ' + totalPages + ' · ' + totalItems + ' items';
        }
        if (setPrevBtn) setPrevBtn.disabled = currentPage <= 1 || loadingSlice;
        if (setNextBtn) setNextBtn.disabled = currentPage >= totalPages || loadingSlice;
    }
    if (fullMenuLink) {
        var href = '/menu.php' + (currentCatId > 0 ? '?category=' + encodeURIComponent(currentCatId) : '');
        fullMenuLink.href = href;
        fullMenuLink.textContent = totalItems > TABLE_SLOTS
            ? ('Search all ' + totalItems + ' →')
            : 'Full Menu →';
    }
}

function applySliceData(data, direction) {
    if (!data || !Array.isArray(data.items) || !data.items.length) return;

    ITEMS = data.items.slice();
    N = ITEMS.length;
    STEP_DEG = 360 / N;
    STEP_RAD = (2 * Math.PI) / N;
    currentCatId = Number(data.category_id) || 0;
    currentPage = Number(data.page) || 1;
    totalPages = Math.max(1, Number(data.total_pages) || 1);
    totalItems = Number(data.total) || N;
    currentIndex = 0;

    if (elCourseTotal) elCourseTotal.textContent = String(N);
    if (elDetailTotal) elDetailTotal.textContent = String(N);

    // Subtle dealing transition: sink old plates, swap, spin slightly into place
    showcase.classList.add('is-dealing');
    var spinIn = direction === 'prev' ? -22 : 22;

    setTimeout(function() {
        calcLayout();
        buildPlates();
        rebuildProgressBars();
        rotDeg = prefersReduced ? 0 : spinIn;
        targetRotDeg = 0;
        applyLayout();
        setActiveDish(0, { forceRefresh: true });
        updatePagerUI();

        requestAnimationFrame(function() {
            showcase.classList.remove('is-dealing');
            if (!prefersReduced) {
                animateRotationTo(0, false);
            }
        });
    }, prefersReduced ? 0 : 210);
}

function loadTableSlice(catId, page, direction) {
    if (loadingSlice) return;
    if (isDetailOpen) closeDetail();
    stopAutoLoop();

    var key = catId + ':' + page;
    if (Object.prototype.hasOwnProperty.call(sliceCache, key)) {
        applySliceData(sliceCache[key], direction);
        if (autoEnabled) startAutoLoop();
        return;
    }

    loadingSlice = true;
    var seq = ++sliceReqSeq;
    showcase.classList.add('is-loading-slice');
    updatePagerUI();

    var url = window.location.pathname + '?ts_feed=1&category=' + encodeURIComponent(catId) + '&page=' + encodeURIComponent(page);
    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (seq !== sliceReqSeq) return;
            loadingSlice = false;
            showcase.classList.remove('is-loading-slice');
            if (data && Array.isArray(data.items) && data.items.length) {
                sliceCache[key] = data;
                applySliceData(data, direction);
            }
            updatePagerUI();
            if (autoEnabled) startAutoLoop();
        })
        .catch(function() {
            if (seq !== sliceReqSeq) return;
            loadingSlice = false;
            showcase.classList.remove('is-loading-slice');
            updatePagerUI();
            if (autoEnabled) startAutoLoop();
        });
}

if (catRail) {
    var catChips = Array.prototype.slice.call(catRail.querySelectorAll('.ts-cat-chip'));
    catChips.forEach(function(chip) {
        chip.addEventListener('click', function() {
            var nextCat = parseInt(chip.dataset.cat, 10) || 0;
            if (nextCat === currentCatId && currentPage === 1) return;
            catChips.forEach(function(c) {
                var active = c === chip;
                c.classList.toggle('active', active);
                c.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            loadTableSlice(nextCat, 1, 'next');
        });
    });
}

if (setPrevBtn) {
    setPrevBtn.addEventListener('click', function() {
        if (currentPage > 1) loadTableSlice(currentCatId, currentPage - 1, 'prev');
    });
}
if (setNextBtn) {
    setNextBtn.addEventListener('click', function() {
        if (currentPage < totalPages) loadTableSlice(currentCatId, currentPage + 1, 'next');
    });
}

// ── True 3D Plate Lift Detail Mode (Origin-Aware) ────────────
function openDetail(idx, sourceEl) {
    var normalized = (typeof idx === 'number') ? ((idx % N) + N) % N : currentIndex;
    var item = ITEMS[normalized];
    if (!item) return;

    // Capture exact screen position of the clicked plate while mid-rotation
    var originRect = null;
    var plateEl = sourceEl || plateNodes[normalized];
    if (plateEl && !isDetailOpen) {
        originRect = plateEl.getBoundingClientRect();
    }

    // Lock turntable rotation smoothly onto the selected dish
    clearTimeout(closeTimer);
    cancelAnimationFrame(rafId);
    rafId = null;
    stopAutoLoop();

    var alreadyOpen = isDetailOpen;
    isDetailOpen = true;
    showcase.dataset.mode = 'detail';
    showcase.classList.add('is-detail-open');
    detailLayer.setAttribute('aria-hidden', 'false');
    if (layout.isMobile) document.body.style.overflow = 'hidden';

    // Rotate blurred background turntable smoothly to active seat
    goToIndex(normalized, {
        forceDetailRefresh: true,
        animateHeroSwap: alreadyOpen && normalized !== currentIndex
    });
    applyTableTilt();

    if (!alreadyOpen) {
        populateHeroPlate(item);
        resetHeroTilt();

        if (!prefersReduced && originRect && heroRotor) {
            isTransitioning = true;
            // Measure hero plate destination
            var destRect = heroRotor.getBoundingClientRect();
            var ox = (originRect.left + originRect.width / 2) - (destRect.left + destRect.width / 2);
            var oy = (originRect.top + originRect.height / 2) - (destRect.top + destRect.height / 2);
            var os = Math.max(0.28, Math.min(0.85, originRect.width / Math.max(1, destRect.width)));

            heroRotor.style.transition = 'none';
            heroRotor.style.transform =
                'translate3d(' + ox.toFixed(1) + 'px, ' + oy.toFixed(1) + 'px, -160px) scale(' + os.toFixed(3) + ') rotateY(-24deg) rotateX(18deg)';
            heroRotor.style.opacity = '0.82';

            // Trigger reflow then lift smoothly into foreground 3D spotlight
            void heroRotor.offsetWidth;
            heroRotor.style.transition = '';
            heroRotor.style.transform = '';
            heroRotor.style.opacity = '';
            setTimeout(function() { isTransitioning = false; }, 760);
        }
    }

    setTimeout(function() {
        if (isDetailOpen && backBtn) backBtn.focus({ preventScroll: true });
    }, 160);
}

function closeDetail() {
    if (!isDetailOpen) return;
    isDetailOpen = false;
    isTransitioning = true;
    resetHeroTilt();

    // Lower plate smoothly back toward the active seat on the turntable
    if (!prefersReduced && plateNodes[currentIndex] && heroRotor) {
        var targetRect = plateNodes[currentIndex].getBoundingClientRect();
        var curRect = heroRotor.getBoundingClientRect();
        var tx = (targetRect.left + targetRect.width / 2) - (curRect.left + curRect.width / 2);
        var ty = (targetRect.top + targetRect.height / 2) - (curRect.top + curRect.height / 2);
        var ts = Math.max(0.28, Math.min(0.85, targetRect.width / Math.max(1, curRect.width)));
        heroRotor.style.transform =
            'translate3d(' + tx.toFixed(1) + 'px, ' + ty.toFixed(1) + 'px, -140px) scale(' + ts.toFixed(3) + ') rotateY(16deg) rotateX(-12deg)';
        heroRotor.style.opacity = '0';
    }

    showcase.dataset.mode = 'overview';
    showcase.classList.remove('is-detail-open');
    detailLayer.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    applyTableTilt();

    clearTimeout(closeTimer);
    closeTimer = setTimeout(function() {
        if (heroRotor) {
            heroRotor.style.transition = 'none';
            heroRotor.style.transform = '';
            heroRotor.style.opacity = '';
            void heroRotor.offsetWidth;
            heroRotor.style.transition = '';
        }
        isTransitioning = false;
        if (autoEnabled && !isDetailOpen) startAutoLoop();
    }, prefersReduced ? 0 : 480);
}

// ── Interactive 3D Tilt & Specular Sheen on Lifted Hero Plate ─
function applyHeroTilt() {
    if (!heroSlab) return;
    var rx = heroTiltY;
    var ry = heroTiltX;
    heroSlab.style.transform =
        'rotateX(' + rx.toFixed(2) + 'deg) rotateY(' + ry.toFixed(2) + 'deg) translateZ(26px)';
    if (heroShadow) {
        var sx = -ry * 2.1;
        var sy = 26 + rx * 1.4;
        var sc = 0.94 - Math.min(0.08, (Math.abs(rx) + Math.abs(ry)) * 0.0025);
        heroShadow.style.transform =
            'translate3d(' + sx.toFixed(1) + 'px, ' + sy.toFixed(1) + 'px, -60px) scale(' + sc.toFixed(3) + ')';
    }
    if (heroSpecular) {
        var gx = 32 + ry * 2.6;
        var gy = 22 - rx * 2.6;
        heroSpecular.style.background =
            'radial-gradient(ellipse 64% 50% at ' + gx.toFixed(1) + '% ' + gy.toFixed(1) + '%, rgba(255,244,226,0.28) 0%, rgba(255,220,175,0.08) 38%, transparent 72%)';
    }
}

function stepHeroTilt() {
    heroTiltX += (heroTiltTargetX - heroTiltX) * 0.12;
    heroTiltY += (heroTiltTargetY - heroTiltY) * 0.12;
    applyHeroTilt();
    if (Math.abs(heroTiltTargetX - heroTiltX) > 0.04 || Math.abs(heroTiltTargetY - heroTiltY) > 0.04) {
        heroTiltRaf = requestAnimationFrame(stepHeroTilt);
    } else {
        heroTiltRaf = null;
    }
}

function resetHeroTilt() {
    heroTiltTargetX = 0;
    heroTiltTargetY = 0;
    if (!heroTiltRaf) heroTiltRaf = requestAnimationFrame(stepHeroTilt);
}

if (heroStage) {
    heroStage.addEventListener('pointermove', function(e) {
        if (!isDetailOpen || prefersReduced) return;
        if (heroDragging) {
            var dx = e.clientX - heroDragStartX;
            var dy = e.clientY - heroDragStartY;
            heroTiltTargetX = Math.max(-22, Math.min(22, heroDragBaseX + dx * 0.16));
            heroTiltTargetY = Math.max(-18, Math.min(18, heroDragBaseY - dy * 0.16));
        } else if (e.pointerType === 'mouse') {
            var rect = heroStage.getBoundingClientRect();
            var nx = (e.clientX - rect.left) / Math.max(1, rect.width) - 0.5;
            var ny = (e.clientY - rect.top) / Math.max(1, rect.height) - 0.5;
            heroTiltTargetX = nx * 24;
            heroTiltTargetY = -ny * 20;
        } else {
            return;
        }
        if (!heroTiltRaf) heroTiltRaf = requestAnimationFrame(stepHeroTilt);
    });

    heroStage.addEventListener('pointerdown', function(e) {
        if (!isDetailOpen || prefersReduced) return;
        heroDragging = true;
        heroDragStartX = e.clientX;
        heroDragStartY = e.clientY;
        heroDragBaseX = heroTiltTargetX;
        heroDragBaseY = heroTiltTargetY;
        heroStage.classList.add('is-tilting');
    });

    var endHeroDrag = function() {
        if (!heroDragging) return;
        heroDragging = false;
        heroStage.classList.remove('is-tilting');
        resetHeroTilt();
    };
    heroStage.addEventListener('pointerup', endHeroDrag);
    heroStage.addEventListener('pointercancel', endHeroDrag);
    heroStage.addEventListener('pointerleave', function() {
        if (!heroDragging) resetHeroTilt();
    });
}

// ── Polar Pointer Drag with Inertia on Turntable ─────────────
function getTableCenterScreen() {
    var rect = tableEl.getBoundingClientRect();
    return {
        x: rect.left + rect.width / 2,
        y: rect.top + rect.height / 2
    };
}

function angleFromCenter(clientX, clientY) {
    var c = getTableCenterScreen();
    return Math.atan2(clientY - c.y, clientX - c.x) * (180 / Math.PI);
}

stage.addEventListener('pointerdown', function(e) {
    if (isDetailOpen) return;
    if (e.button !== 0 && e.pointerType === 'mouse') return;

    activePointerId = e.pointerId;
    pointerCaptured = false;
    isDragging = true;
    pointerMoved = 0;
    angularVel = 0;
    prevAngleDeg = angleFromCenter(e.clientX, e.clientY);
    lastMoveTs = performance.now();
    cancelAnimationFrame(rafId);
    rafId = null;
});

stage.addEventListener('pointermove', function(e) {
    if (!isDragging || e.pointerId !== activePointerId) return;

    var now = performance.now();
    var currAngle = angleFromCenter(e.clientX, e.clientY);
    var delta = shortestDeltaDeg(prevAngleDeg, currAngle);
    var dt = Math.max(8, now - lastMoveTs);

    prevAngleDeg = currAngle;
    lastMoveTs = now;
    pointerMoved += Math.abs(delta) * 2.5;

    if (!pointerCaptured && pointerMoved > 6) {
        pointerCaptured = true;
        showcase.classList.add('is-dragging');
        try { stage.setPointerCapture(e.pointerId); } catch (_) {}
    }
    if (!pointerCaptured) return;

    rotDeg += delta;
    targetRotDeg = rotDeg;
    angularVel = delta / dt;
    applyWheelRotation(rotDeg);

    if (N > 1) {
        var ni = nearestIndex(rotDeg);
        if (ni !== currentIndex) setActiveDish(ni);
    }
});

function finishDrag(e) {
    if (!isDragging || (e && activePointerId !== null && e.pointerId !== activePointerId)) return;
    isDragging = false;
    pointerCaptured = false;
    activePointerId = null;
    showcase.classList.remove('is-dragging');

    if (pointerMoved > 8 && N > 1) {
        var projected = rotDeg + Math.max(-90, Math.min(90, angularVel * 140));
        var ni = nearestIndex(projected);
        var desired = -(ni * STEP_DEG);
        var delta = shortestDeltaDeg(rotDeg, desired);
        targetRotDeg = rotDeg + delta;
        animateRotationTo(targetRotDeg, false);
        setActiveDish(ni);
    }
}

stage.addEventListener('pointerup', finishDrag);
stage.addEventListener('pointercancel', finishDrag);

// ── Wheel Scrolling (horizontal anywhere; vertical on table) ─
showcase.addEventListener('wheel', function(e) {
    if (isDetailOpen) return;
    if (N <= 1) return;
    if (e.target.closest('.ts-cat-rail') || e.target.closest('.ts-detail-info')) return;

    var horiz = Math.abs(e.deltaX) > Math.abs(e.deltaY);
    var overTable = !!e.target.closest('.ts-table');
    if (!horiz && !overTable) return;

    var rawDelta = horiz ? e.deltaX : e.deltaY;
    if (Math.abs(rawDelta) < 0.5) return;

    if (!horiz) {
        if (rawDelta > 0 && currentIndex === N - 1) return;
        if (rawDelta < 0 && currentIndex === 0) return;
    }

    e.preventDefault();
    cancelAnimationFrame(rafId);
    rafId = null;

    var degStep = Math.max(-28, Math.min(28, -rawDelta * 0.24));
    rotDeg += degStep;
    targetRotDeg = rotDeg;
    applyWheelRotation(rotDeg);

    var ni = nearestIndex(rotDeg);
    if (ni !== currentIndex) setActiveDish(ni);

    clearTimeout(wheelTimer);
    wheelTimer = setTimeout(function() {
        goToIndex(nearestIndex(rotDeg));
    }, 150);
}, { passive: false });

// ── Subtle 3D Table Tilt Parallax (desktop overview) ─────────
showcase.addEventListener('pointermove', function(e) {
    if (layout.isMobile || isDetailOpen || isDragging || prefersReduced) return;
    var rect = showcase.getBoundingClientRect();
    var nx = (e.clientX - rect.left) / Math.max(1, rect.width) - 0.5;
    var ny = (e.clientY - rect.top) / Math.max(1, rect.height) - 0.5;
    tiltTargetX = nx * 5.5;
    tiltTargetY = -ny * 4.5;
    if (!tiltRaf) tiltRaf = requestAnimationFrame(stepTableTilt);
});

showcase.addEventListener('pointerleave', function() {
    tiltTargetX = 0;
    tiltTargetY = 0;
    if (!tiltRaf && !layout.isMobile && !isDetailOpen && !prefersReduced) {
        tiltRaf = requestAnimationFrame(stepTableTilt);
    }
});

function stepTableTilt() {
    tiltX += (tiltTargetX - tiltX) * 0.08;
    tiltY += (tiltTargetY - tiltY) * 0.08;
    applyTableTilt();
    if (Math.abs(tiltTargetX - tiltX) > 0.02 || Math.abs(tiltTargetY - tiltY) > 0.02) {
        tiltRaf = requestAnimationFrame(stepTableTilt);
    } else {
        tiltRaf = null;
    }
}

// ── Auto-turn toggle ─────────────────────────────────────────
function startAutoLoop() {
    stopAutoLoop();
    if (!autoEnabled || N <= 1 || isDetailOpen) return;
    autoTimer = setInterval(function() {
        if (document.hidden || isDragging || isHoverPlate || isDetailOpen || loadingSlice) return;
        goToIndex(currentIndex + 1);
    }, 4600);
}

function stopAutoLoop() {
    if (autoTimer) {
        clearInterval(autoTimer);
        autoTimer = null;
    }
}

if (autoToggleBtn) {
    autoToggleBtn.addEventListener('click', function() {
        autoEnabled = !autoEnabled;
        autoToggleBtn.setAttribute('aria-pressed', autoEnabled ? 'true' : 'false');
        autoToggleBtn.classList.toggle('is-on', autoEnabled);
        if (autoEnabled) startAutoLoop(); else stopAutoLoop();
    });
}

// ── Controls & Keyboard ──────────────────────────────────────
if (inspectBtn) inspectBtn.addEventListener('click', function() { openDetail(currentIndex, plateNodes[currentIndex]); });
if (backBtn) backBtn.addEventListener('click', closeDetail);
if (detailScrim) detailScrim.addEventListener('click', closeDetail);

if (prevBtn) prevBtn.addEventListener('click', function() { goToIndex(currentIndex - 1); });
if (nextBtn) nextBtn.addEventListener('click', function() { goToIndex(currentIndex + 1); });
if (detailPrevBtn) detailPrevBtn.addEventListener('click', function() { goToIndex(currentIndex - 1, { animateHeroSwap: true }); });
if (detailNextBtn) detailNextBtn.addEventListener('click', function() { goToIndex(currentIndex + 1, { animateHeroSwap: true }); });

document.addEventListener('keydown', function(e) {
    var tag = (e.target && e.target.tagName) || '';
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;

    if (e.key === 'Escape' && isDetailOpen) {
        e.preventDefault();
        closeDetail();
        return;
    }
    if (!isDetailOpen) {
        var r = showcase.getBoundingClientRect();
        var inView = r.bottom > 100 && r.top < window.innerHeight - 100;
        if (!inView) return;
    }
    if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
        if (isDetailOpen || document.activeElement === showcase || showcase.contains(document.activeElement)) {
            e.preventDefault();
            goToIndex(currentIndex + 1, { animateHeroSwap: isDetailOpen });
        }
    } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
        if (isDetailOpen || document.activeElement === showcase || showcase.contains(document.activeElement)) {
            e.preventDefault();
            goToIndex(currentIndex - 1, { animateHeroSwap: isDetailOpen });
        }
    } else if (e.key === 'Enter' && !isDetailOpen && document.activeElement === showcase) {
        e.preventDefault();
        openDetail(currentIndex, plateNodes[currentIndex]);
    }
});

// ── Inline Order & Customizations ────────────────────────────
function resetOrderState() {
    selectedOpts = {};
    custGroups = [];
    qty = 1;
    if (qtyValEl) qtyValEl.textContent = '1';
    setFeedback('', '');
    updateTotalPrice();
}

function computeUnitExtra() {
    var extra = 0;
    custGroups.forEach(function(g) {
        var chosen = selectedOpts[g.id] || [];
        (g.options || []).forEach(function(opt) {
            if (chosen.indexOf(Number(opt.id)) !== -1) {
                extra += Number(opt.extra_price) || 0;
            }
        });
    });
    return extra;
}

function updateTotalPrice() {
    var item = ITEMS[currentIndex];
    if (!item || !addLabel) return;
    var total = ((Number(item.priceRaw) || 0) + computeUnitExtra()) * qty;
    addLabel.textContent = 'Add to Cart — ' + formatBirr(total);
}

function setFeedback(msg, kind) {
    if (!feedbackEl) return;
    feedbackEl.textContent = msg;
    feedbackEl.className = 'ts-feedback' + (msg ? ' show ' + (kind || '') : '');
}

if (qtyDecBtn) {
    qtyDecBtn.addEventListener('click', function() {
        qty = Math.max(1, qty - 1);
        qtyValEl.textContent = String(qty);
        updateTotalPrice();
    });
}
if (qtyIncBtn) {
    qtyIncBtn.addEventListener('click', function() {
        qty = Math.min(99, qty + 1);
        qtyValEl.textContent = String(qty);
        updateTotalPrice();
    });
}

function renderCustomizations(groups) {
    custGroups = groups || [];
    selectedOpts = {};

    if (!custArea) return;
    if (!custGroups.length) {
        custArea.innerHTML = '';
        updateTotalPrice();
        return;
    }

    var html = '';
    custGroups.forEach(function(g) {
        var gid = Number(g.id);
        var isReq = Number(g.is_required) === 1 || g.is_required === true;
        var gType = g.type === 'radio' ? 'radio' : 'checkbox';
        html += '<div class="ts-cust-group">';
        html += '<div class="ts-cust-group-name">' + esc(g.name) + (isReq ? ' <span class="ts-req">*</span>' : '') + '</div>';
        html += '<div class="ts-cust-options">';
        (g.options || []).forEach(function(opt) {
            var oid = Number(opt.id);
            var isDef = Number(opt.is_default) === 1 || opt.is_default === true;
            var extraNum = Number(opt.extra_price) || 0;
            var extraTxt = extraNum > 0 ? ' +' + extraNum.toFixed(2) : '';
            if (isDef) {
                if (!selectedOpts[gid]) selectedOpts[gid] = [];
                if (gType === 'radio') selectedOpts[gid] = [oid];
                else if (selectedOpts[gid].indexOf(oid) === -1) selectedOpts[gid].push(oid);
            }
            html += '<button type="button" class="ts-opt' + (isDef ? ' checked' : '') + '"'
                + ' data-gid="' + gid + '" data-oid="' + oid + '" data-type="' + gType + '"'
                + ' data-max="' + (Number(g.max_select) || 0) + '"'
                + ' aria-pressed="' + (isDef ? 'true' : 'false') + '">'
                + esc(opt.name)
                + (extraTxt ? '<span class="ts-opt-price">' + esc(extraTxt) + '</span>' : '')
                + '</button>';
        });
        html += '</div></div>';
    });

    custArea.innerHTML = html;
    custArea.querySelectorAll('.ts-opt').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var gid = Number(btn.dataset.gid);
            var oid = Number(btn.dataset.oid);
            var type = btn.dataset.type;
            var maxSel = Number(btn.dataset.max) || 0;

            if (type === 'radio') {
                custArea.querySelectorAll('.ts-opt[data-gid="' + gid + '"]').forEach(function(o) {
                    o.classList.remove('checked');
                    o.setAttribute('aria-pressed', 'false');
                });
                btn.classList.add('checked');
                btn.setAttribute('aria-pressed', 'true');
                selectedOpts[gid] = [oid];
            } else {
                if (!selectedOpts[gid]) selectedOpts[gid] = [];
                var pos = selectedOpts[gid].indexOf(oid);
                if (pos === -1) {
                    if (maxSel > 0 && selectedOpts[gid].length >= maxSel) {
                        setFeedback('Maximum ' + maxSel + ' option(s) allowed for this group.', 'error');
                        return;
                    }
                    selectedOpts[gid].push(oid);
                    btn.classList.add('checked');
                    btn.setAttribute('aria-pressed', 'true');
                } else {
                    selectedOpts[gid].splice(pos, 1);
                    btn.classList.remove('checked');
                    btn.setAttribute('aria-pressed', 'false');
                }
            }
            setFeedback('', '');
            updateTotalPrice();
        });
    });

    updateTotalPrice();
}

function loadCustomizations(idx) {
    var item = ITEMS[idx];
    if (!item || !custArea) return;

    var seq = ++custReqSeq;
    if (Object.prototype.hasOwnProperty.call(custCache, item.id)) {
        renderCustomizations(custCache[item.id]);
        return;
    }

    custArea.innerHTML = '';
    fetch('/user/customize.php?item_id=' + encodeURIComponent(item.id))
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (seq !== custReqSeq) return;
            var groups = (data && Array.isArray(data.groups)) ? data.groups : [];
            custCache[item.id] = groups;
            renderCustomizations(groups);
        })
        .catch(function() {
            if (seq !== custReqSeq) return;
            custArea.innerHTML = '';
            updateTotalPrice();
        });
}

if (addBtn) {
    addBtn.addEventListener('click', function() {
        if (addBusy) return;
        if (!LOGGED) {
            window.location.href = '/admin/login.php';
            return;
        }

        for (var i = 0; i < custGroups.length; i++) {
            var g = custGroups[i];
            var count = (selectedOpts[Number(g.id)] || []).length;
            var isReq = Number(g.is_required) === 1 || g.is_required === true;
            var minSel = Number(g.min_select) || 0;
            if (isReq && count === 0) {
                setFeedback('Please choose an option for "' + g.name + '".', 'error');
                return;
            }
            if (count < minSel) {
                setFeedback('Choose at least ' + minSel + ' option(s) for "' + g.name + '".', 'error');
                return;
            }
        }

        var item = ITEMS[currentIndex];
        var opts = [];
        Object.keys(selectedOpts).forEach(function(gid) {
            selectedOpts[gid].forEach(function(oid) { opts.push(oid); });
        });

        var body = new URLSearchParams();
        body.append('action', 'add');
        body.append('menu_item_id', item.id);
        body.append('csrf_token', CSRF);
        body.append('quantity', String(qty));
        opts.forEach(function(id) { body.append('customization_options[]', String(id)); });

        addBusy = true;
        addBtn.classList.add('loading');
        addLabel.textContent = 'Adding…';
        setFeedback('', '');

        fetch('/user/cart_update.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body.toString()
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            addBusy = false;
            addBtn.classList.remove('loading');
            if (!data) {
                setFeedback('Could not update cart. Please try again.', 'error');
                updateTotalPrice();
                return;
            }
            if (data.error === 'login_required') {
                window.location.href = '/admin/login.php';
                return;
            }
            if (data.status !== 'ok') {
                var errMsg = Array.isArray(data.details) && data.details.length
                    ? data.details[0]
                    : (data.error === 'item_unavailable'
                        ? 'This dish is currently unavailable.'
                        : 'Could not add to cart. Please try again.');
                setFeedback(errMsg, 'error');
                updateTotalPrice();
                return;
            }
            var badge = document.getElementById('navCartBadge');
            if (badge && data.cart_count !== undefined) badge.textContent = data.cart_count;
            addLabel.textContent = '✓ Added to Cart';
            setFeedback('Added ' + qty + ' × ' + item.name + ' to your cart.', 'success');
            setTimeout(function() {
                if (!addBusy) updateTotalPrice();
            }, 1900);
        })
        .catch(function() {
            addBusy = false;
            addBtn.classList.remove('loading');
            setFeedback('Network error — please try again.', 'error');
            updateTotalPrice();
        });
    });
}

// ── Responsive Resize ────────────────────────────────────────
var resizeTimer;
window.addEventListener('resize', function() {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function() {
        calcLayout();
        applyLayout();
        if (!layout.isMobile) document.body.style.overflow = '';
    }, 100);
});

// ── Init ─────────────────────────────────────────────────────
showcase.setAttribute('tabindex', '0');
calcLayout();
buildPlates();
rebuildProgressBars();
applyLayout();
setActiveDish(0, { forceRefresh: true });
updatePagerUI();

})();
</script>
<?php endif; ?>

<script>
// ── Homepage Quick Add to Cart & Horizontal Dish Carousels ──
(function() {
    'use strict';
    var MENU_CSRF   = <?= json_encode(csrfToken()) ?>;
    var MENU_LOGGED = <?= $loggedIn ? 'true' : 'false' ?>;

    window.quickAddToCart = function(btn, itemId) {
        if (!MENU_LOGGED) {
            window.location.href = '/admin/login.php';
            return;
        }
        if (!btn || btn.dataset.busy === '1') return;
        btn.dataset.busy = '1';
        var orig = btn.textContent;
        btn.textContent = 'Adding…';

        var body = new URLSearchParams({
            action: 'add',
            menu_item_id: String(itemId),
            quantity: '1',
            csrf_token: MENU_CSRF
        });
        fetch('/user/cart_update.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: body.toString()
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data && data.error === 'login_required') {
                window.location.href = '/admin/login.php';
                return;
            }
            if (data && data.status === 'ok') {
                var badge = document.getElementById('navCartBadge');
                if (badge && data.cart_count !== undefined) badge.textContent = data.cart_count;
                btn.textContent = 'Added ✓';
                btn.classList.add('is-added');
            } else {
                btn.textContent = 'Try again';
            }
            setTimeout(function() {
                btn.textContent = orig;
                btn.classList.remove('is-added');
                btn.dataset.busy = '';
            }, 1500);
        })
        .catch(function() {
            btn.textContent = orig;
            btn.dataset.busy = '';
        });
    };

    document.querySelectorAll('[data-carousel]').forEach(function(wrap) {
        var track = wrap.querySelector('.dish-carousel');
        var prev  = wrap.querySelector('.carousel-arrow-prev');
        var next  = wrap.querySelector('.carousel-arrow-next');
        if (!track || !prev || !next) return;

        function updateArrows() {
            var maxScroll = track.scrollWidth - track.clientWidth - 2;
            prev.hidden = maxScroll <= 4 || track.scrollLeft <= 2;
            next.hidden = maxScroll <= 4 || track.scrollLeft >= maxScroll;
        }

        function scrollStep(dir) {
            var card = track.querySelector('.dish-card');
            var step = card ? (card.getBoundingClientRect().width + 20) * 2 : track.clientWidth * 0.8;
            track.scrollBy({ left: dir * step, behavior: 'smooth' });
        }

        prev.addEventListener('click', function() { scrollStep(-1); });
        next.addEventListener('click', function() { scrollStep(1); });
        track.addEventListener('scroll', updateArrows, { passive: true });
        window.addEventListener('resize', updateArrows);
        updateArrows();
    });
})();
</script>

</body>
</html>
