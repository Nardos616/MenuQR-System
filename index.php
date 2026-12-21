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

$loggedIn = !empty($_SESSION['user_id']);
$userId   = $loggedIn ? (int)$_SESSION['user_id'] : 0;
$userName = $_SESSION['user_name'] ?? '';

// ── Table items: up to 8, images prioritised ───────────────
$tableStmt = $pdo->query(
    "SELECT m.id, m.food_name, m.description, m.price, m.image, m.category_id,
            c.category_name
     FROM menu_items m
     JOIN categories c ON c.id = m.category_id
     WHERE m.availability = 1
     ORDER BY (m.image IS NOT NULL AND m.image != '') DESC,
              m.created_at DESC
     LIMIT 8"
);
$tableItems = $tableStmt->fetchAll();

// Emoji fallback by category keyword
function categoryEmoji(string $cat): string {
    $map = ['drink'=>'🥤','juice'=>'🧃','coffee'=>'☕','tea'=>'🍵',
            'burger'=>'🍔','pizza'=>'🍕','pasta'=>'🍝','salad'=>'🥗',
            'dessert'=>'🍰','chicken'=>'🍗','beef'=>'🥩','soup'=>'🍜',
            'sandwich'=>'🥪','rice'=>'🍚','fish'=>'🐟','shrimp'=>'🍤'];
    $lower = strtolower($cat);
    foreach ($map as $key => $emoji) {
        if (str_contains($lower, $key)) return $emoji;
    }
    return '🍽️';
}

// Build JSON data for JS
$tableData = array_map(function($item) {
    $img    = $item['image'] ?? '';
    $hasImg = $img !== '' && file_exists(__DIR__ . '/uploads/menu/' . $img);
    return [
        'id'       => (int)$item['id'],
        'name'     => $item['food_name'],
        'category' => $item['category_name'],
        'price'    => number_format((float)$item['price'], 2),
        'priceRaw' => (float)$item['price'],
        'desc'     => $item['description'] ?? '',
        'img'      => $hasImg ? '/uploads/menu/' . rawurlencode($img) : '',
        'emoji'    => categoryEmoji($item['category_name']),
    ];
}, $tableItems);

// ── Sections below the showcase ────────────────────────────
$catStmt = $pdo->query(
    "SELECT c.id, c.category_name, COUNT(m.id) AS item_count
     FROM categories c
     INNER JOIN menu_items m ON m.category_id = c.id AND m.availability = 1
     GROUP BY c.id ORDER BY c.category_name ASC"
);
$categories = $catStmt->fetchAll();

if ($loggedIn) {
    $recommendedItems = getPersonalRecommendations($pdo, $userId, 6);
    $isPersonalised   = true;
} else {
    $recommendedItems = getPopularItems($pdo, 6);
    $isPersonalised   = false;
}
$shownIds     = array_column($recommendedItems, 'id');
$popularItems = getPopularItems($pdo, 6, $shownIds);

$featuredStmt = $pdo->query(
    "SELECT m.id, m.food_name, m.description, m.price, m.image, m.category_id,
            c.category_name
     FROM menu_items m JOIN categories c ON c.id = m.category_id
     WHERE m.availability = 1
     ORDER BY m.created_at DESC, m.id DESC LIMIT 6"
);
$featuredItems = $featuredStmt->fetchAll();
$catIcons = ['🍔','🍕','🌮','🍜','🥗','🍣','🥩','🍰','🥤','☕','🍺','🍷'];

// Reusable card renderer — unchanged
function renderCard(array $item, string $baseDir, bool $showReason = false): void {
    $imgFile = $item['image'] ?? '';
    $hasImg  = $imgFile && file_exists($baseDir . '/uploads/menu/' . $imgFile);
    $reason  = $item['rec_reason'] ?? '';
    ?>
    <div class="food-card food-card-clickable" onclick="window.location='/menu.php'">
        <div class="food-card-img-wrap">
            <?php if ($hasImg): ?>
                <img class="food-card-img"
                     src="/uploads/menu/<?= htmlspecialchars($imgFile,ENT_QUOTES,'UTF-8') ?>"
                     alt="<?= htmlspecialchars($item['food_name'],ENT_QUOTES,'UTF-8') ?>"
                     loading="lazy">
            <?php else: ?>
                <div class="food-card-placeholder">
                    <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                </div>
            <?php endif; ?>
            <span class="food-card-cat"><?= htmlspecialchars($item['category_name'],ENT_QUOTES,'UTF-8') ?></span>
            <?php if ($showReason && ($reason??'') && $reason !== 'popular'): ?>
                <span class="rec-reason-badge"><?= recReasonLabel($reason) ?></span>
            <?php endif; ?>
        </div>
        <div class="food-card-body">
            <div class="food-card-name"><?= htmlspecialchars($item['food_name'],ENT_QUOTES,'UTF-8') ?></div>
            <div class="food-card-desc">
                <?= $item['description'] ? htmlspecialchars($item['description'],ENT_QUOTES,'UTF-8') : '<em>No description.</em>' ?>
            </div>
        </div>
        <div class="food-card-footer">
            <span class="food-price">Birr <?= number_format((float)$item['price'],2) ?></span>
            <a href="/menu.php" class="btn-add-cart" onclick="event.stopPropagation()">
                <svg viewBox="0 0 24 24"><path d="M11 9h2V6h3V4h-3V1h-2v3H8v2h3v3zm-4 9c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2zM7.17 14.75L7.2 15H19v-2H8.52L7 5H2V7h3.4l2.17 7.75z"/></svg>
                Add
            </a>
        </div>
    </div>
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
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<?php require_once __DIR__ . '/customer/includes/header.php'; ?>

<!-- =========================================================
     INTERACTIVE 3D DINING TABLE SHOWCASE
     Overview (revolving table) <-> Zoomed-in dish detail view
     ========================================================= -->
<?php if (!empty($tableItems)):
    $firstItem = $tableItems[0];
    $firstTitle = $firstItem['food_name'];
    $commaPos = strpos($firstTitle, ',');
    if ($commaPos !== false) {
        $firstTitleHtml = htmlspecialchars(substr($firstTitle, 0, $commaPos + 1), ENT_QUOTES, 'UTF-8')
            . ' <em>' . htmlspecialchars(trim(substr($firstTitle, $commaPos + 1)), ENT_QUOTES, 'UTF-8') . '</em>';
    } else {
        $firstTitleHtml = htmlspecialchars($firstTitle, ENT_QUOTES, 'UTF-8');
    }
?>
<section class="ts-showcase" id="tsShowcase" aria-label="Interactive 3D menu showcase" data-mode="overview">

    <!-- Dark linen backdrop & ambient warm light layers -->
    <div class="ts-backdrop" aria-hidden="true"></div>
    <div class="ts-vignette" aria-hidden="true"></div>

    <!-- LEFT EDITORIAL PANEL (Overview + Focused Detail states) -->
    <div class="ts-left" id="tsLeft">

        <!-- OVERVIEW VIEW -->
        <div class="ts-view ts-view-overview" id="tsOverviewView">
            <div class="ts-course-row">
                <span class="ts-course-text">Course <span id="tsCourseNum">1</span> of <?= count($tableItems) ?></span>
                <div class="ts-progress" id="tsProgress" role="tablist" aria-label="Select dish">
                    <?php foreach ($tableItems as $i => $ti): ?>
                        <button type="button"
                                class="ts-seg<?= $i === 0 ? ' active' : '' ?>"
                                data-idx="<?= $i ?>"
                                role="tab"
                                aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"
                                aria-label="View <?= htmlspecialchars($ti['food_name'], ENT_QUOTES, 'UTF-8') ?>"></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="ts-dish-copy" id="tsOverviewCopy">
                <h1 class="ts-dish-name" id="tsDishName"><?= $firstTitleHtml ?></h1>
                <div class="ts-dish-cat" id="tsDishCat"><?= htmlspecialchars($firstItem['category_name'], ENT_QUOTES, 'UTF-8') ?></div>
                <p class="ts-dish-desc" id="tsDishDesc"><?= htmlspecialchars($firstItem['description'] ?: 'Select this dish on the table to customize and order.', ENT_QUOTES, 'UTF-8') ?></p>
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
                <span class="ts-price-inline" id="tsDishPrice">Birr <?= number_format((float)$firstItem['price'], 2) ?></span>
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
                <a class="ts-full-menu-link" href="/menu.php">Full Menu →</a>
            </div>
        </div>

        <!-- FOCUSED DETAIL VIEW (shown when zoomed onto a plate) -->
        <div class="ts-view ts-view-detail" id="tsDetailView" aria-hidden="true">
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
                <span class="ts-course-text">Course <span id="tsDetailCourseNum">1</span> of <?= count($tableItems) ?></span>
                <div class="ts-progress" id="tsDetailProgress" aria-hidden="true">
                    <?php foreach ($tableItems as $i => $ti): ?>
                        <button type="button" class="ts-seg<?= $i === 0 ? ' active' : '' ?>" data-idx="<?= $i ?>" tabindex="-1"></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="ts-dish-copy" id="tsDetailCopy">
                <h2 class="ts-dish-name ts-dish-name-detail" id="tsDetailName"><?= $firstTitleHtml ?></h2>
                <p class="ts-dish-desc ts-dish-desc-detail" id="tsDetailDesc"><?= htmlspecialchars($firstItem['description'] ?: 'Freshly prepared to order.', ENT_QUOTES, 'UTF-8') ?></p>

                <div class="ts-pill-strip" id="tsDetailMeta">
                    <span class="ts-meta-pill" id="tsDetailCat"><?= htmlspecialchars($firstItem['category_name'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="ts-meta-pill ts-meta-price" id="tsDetailBasePrice">Birr <?= number_format((float)$firstItem['price'], 2) ?></span>
                </div>
            </div>

            <!-- Live customization options from /user/customize.php -->
            <div class="ts-cust-area" id="tsCustArea"></div>

            <!-- Inline order row -->
            <div class="ts-order-row">
                <div class="ts-qty" aria-label="Quantity">
                    <button type="button" id="tsQtyDec" aria-label="Decrease quantity">−</button>
                    <span id="tsQtyVal">1</span>
                    <button type="button" id="tsQtyInc" aria-label="Increase quantity">+</button>
                </div>
                <button type="button" class="ts-btn-add" id="tsAddBtn">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 9h2V6h3V4h-3V1h-2v3H8v2h3v3zm-4 9c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2zM7.17 14.75L7.2 15H19v-2H8.52L7 5H2V7h3.4l2.17 7.75z"/></svg>
                    <span id="tsAddLabel">Add to Cart — Birr <?= number_format((float)$firstItem['price'], 2) ?></span>
                </button>
            </div>

            <div class="ts-feedback" id="tsFeedback" role="status" aria-live="polite"></div>

            <div class="ts-detail-footer">
                <a class="ts-detail-link" id="tsViewFullLink" href="/menu.php?search=<?= rawurlencode($firstItem['food_name']) ?>">View full details →</a>
                <?php if (!$loggedIn): ?>
                    <span class="ts-login-note">Sign in required to order</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 3D ROTATING TABLE STAGE -->
    <div class="ts-stage" id="tsStage">
        <div class="ts-camera-wrap" id="tsCameraWrap">
            <div class="ts-camera" id="tsCamera">
                <div class="ts-table-tilt" id="tsTableTilt">
                    <div class="ts-table" id="tsTable">
                        <!-- Stationary contact shadow under table -->
                        <div class="ts-table-shadow" aria-hidden="true"></div>
                        <!-- Outer beveled wooden rim (spins with table) -->
                        <div class="ts-wheel" id="tsWheel">
                            <div class="ts-wood-disc" aria-hidden="true">
                                <div class="ts-wood-planks"></div>
                                <div class="ts-wood-grain"></div>
                                <div class="ts-wood-ring"></div>
                            </div>
                            <div class="ts-center-inlay" aria-hidden="true">
                                <div class="ts-brass-ring"></div>
                            </div>
                            <div class="ts-items" id="tsItems"></div>
                        </div>
                        <!-- Stationary overhead directional lighting over rotating wood -->
                        <div class="ts-lighting" aria-hidden="true"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</section>

<?php else: ?>
<!-- Fallback when menu is empty -->
<section style="min-height:60vh;display:flex;align-items:center;justify-content:center;background:#0a0a0c;color:#fff;text-align:center;padding:3rem 1.5rem;">
    <div>
        <p style="font-size:3rem;margin-bottom:1rem">🍽️</p>
        <h2 style="font-size:1.6rem;font-weight:800;margin-bottom:.5rem">Menu coming soon</h2>
        <p style="color:rgba(255,255,255,.5)">We're still adding items. <a href="/menu.php" style="color:#e94560">Check the menu →</a></p>
    </div>
</section>
<?php endif; ?>

<!-- =========================================================
     CATEGORIES
     ========================================================= -->
<?php if (!empty($categories)): ?>
<div class="section">
    <div class="section-header">
        <div>
            <h2 class="section-title">Browse by <span>Category</span></h2>
            <p class="section-subtitle">Pick your favourite type of food</p>
        </div>
        <a href="/menu.php" class="section-link">View all →</a>
    </div>
    <div class="cat-quick">
        <?php foreach ($categories as $i => $cat): ?>
        <a href="/menu.php?category=<?= (int)$cat['id'] ?>" class="cat-card">
            <div class="cat-card-icon"><?= $catIcons[$i % count($catIcons)] ?></div>
            <div class="cat-card-name"><?= e($cat['category_name']) ?></div>
            <div class="cat-card-count"><?= (int)$cat['item_count'] ?> item<?= $cat['item_count']!=1?'s':'' ?></div>
        </a>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- =========================================================
     RECOMMENDED / POPULAR
     ========================================================= -->
<?php if (!empty($recommendedItems)): ?>
<div class="section" style="padding-top:0;">
    <div class="section-header">
        <div>
            <?php if ($isPersonalised): ?>
                <h2 class="section-title">👤 Recommended <span>for You</span></h2>
                <p class="section-subtitle">Based on your order history with <?= e($userName) ?></p>
            <?php else: ?>
                <h2 class="section-title">🔥 <span>Popular</span> Items</h2>
                <p class="section-subtitle">Most ordered by our customers</p>
            <?php endif; ?>
        </div>
        <a href="/menu.php" class="section-link">See all →</a>
    </div>
    <div class="cards-grid">
        <?php foreach ($recommendedItems as $item): renderCard($item,__DIR__,$isPersonalised); endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($isPersonalised && !empty($popularItems)): ?>
<div class="section" style="padding-top:0;">
    <div class="section-header">
        <div>
            <h2 class="section-title">🔥 <span>Popular</span> Right Now</h2>
            <p class="section-subtitle">What everyone is ordering today</p>
        </div>
        <a href="/menu.php" class="section-link">See all →</a>
    </div>
    <div class="cards-grid">
        <?php foreach ($popularItems as $item): renderCard($item,__DIR__,false); endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- =========================================================
     FEATURED / NEWEST
     ========================================================= -->
<?php if (!empty($featuredItems)): ?>
<div class="section" style="padding-top:0;">
    <div class="section-header">
        <div>
            <h2 class="section-title">✨ <span>New</span> on the Menu</h2>
            <p class="section-subtitle">The latest additions to our menu</p>
        </div>
        <a href="/menu.php" class="section-link">See all →</a>
    </div>
    <div class="cards-grid">
        <?php foreach ($featuredItems as $item): renderCard($item,__DIR__,false); endforeach; ?>
    </div>
</div>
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
<?php if (!empty($tableItems)): ?>
<script>
(function() {
'use strict';

var ITEMS  = <?= json_encode($tableData, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
var N      = ITEMS.length;
var CSRF   = <?= json_encode(csrfToken()) ?>;
var LOGGED = <?= $loggedIn ? 'true' : 'false' ?>;
if (N === 0) return;

var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
var STEP_DEG = 360 / N;
var STEP_RAD = (2 * Math.PI) / N;

// ── DOM refs ─────────────────────────────────────────────────
var showcase     = document.getElementById('tsShowcase');
var stage        = document.getElementById('tsStage');
var cameraWrap   = document.getElementById('tsCameraWrap');
var camera       = document.getElementById('tsCamera');
var tableTilt    = document.getElementById('tsTableTilt');
var tableEl      = document.getElementById('tsTable');
var wheelEl      = document.getElementById('tsWheel');
var itemsEl      = document.getElementById('tsItems');

var overviewCopy = document.getElementById('tsOverviewCopy');
var detailCopy   = document.getElementById('tsDetailCopy');

var elCourseNum       = document.getElementById('tsCourseNum');
var elName            = document.getElementById('tsDishName');
var elCat             = document.getElementById('tsDishCat');
var elDesc            = document.getElementById('tsDishDesc');
var elPrice           = document.getElementById('tsDishPrice');
var progressBtns      = document.querySelectorAll('#tsProgress .ts-seg');

var elDetailCourseNum = document.getElementById('tsDetailCourseNum');
var elDetailName      = document.getElementById('tsDetailName');
var elDetailDesc      = document.getElementById('tsDetailDesc');
var elDetailCat       = document.getElementById('tsDetailCat');
var elDetailBasePrice = document.getElementById('tsDetailBasePrice');
var detailProgBtns    = document.querySelectorAll('#tsDetailProgress .ts-seg');
var detailView        = document.getElementById('tsDetailView');
var overviewView      = document.getElementById('tsOverviewView');
var custArea          = document.getElementById('tsCustArea');
var qtyValEl          = document.getElementById('tsQtyVal');
var addBtn            = document.getElementById('tsAddBtn');
var addLabel          = document.getElementById('tsAddLabel');
var feedbackEl        = document.getElementById('tsFeedback');
var viewFullLink      = document.getElementById('tsViewFullLink');

var inspectBtn        = document.getElementById('tsInspectBtn');
var backBtn           = document.getElementById('tsBackBtn');
var prevBtn           = document.getElementById('tsPrevBtn');
var nextBtn           = document.getElementById('tsNextBtn');
var detailPrevBtn     = document.getElementById('tsDetailPrevBtn');
var detailNextBtn     = document.getElementById('tsDetailNextBtn');
var autoToggleBtn     = document.getElementById('tsAutoToggle');
var qtyDecBtn         = document.getElementById('tsQtyDec');
var qtyIncBtn         = document.getElementById('tsQtyInc');

// ── State ────────────────────────────────────────────────────
var layout = {
    isMobile: false,
    stageW: 1280,
    stageH: 720,
    size: 860,
    ringR: 288,
    plateSize: 196,
    cx: 1100,
    cy: 360,
    activeAngleRad: Math.PI,
    zoomScale: 1.9,
    zoomDx: 0,
    zoomDy: 0
};

var currentIndex  = 0;
var rotDeg        = 0;
var targetRotDeg  = 0;
var rafId         = null;
var isZoomed      = false;
var isDragging    = false;
var isHoverPlate  = false;
var pointerMoved  = 0;
var activePointerId = null;
var pointerCaptured = false;
var prevAngleDeg  = 0;
var angularVel    = 0;
var lastMoveTs    = 0;
var wheelTimer    = null;
var swapTimer     = null;
var tiltTargetX   = 0;
var tiltTargetY   = 0;
var tiltX         = 0;
var tiltY         = 0;
var tiltRaf       = null;
var autoEnabled   = false;
var autoTimer     = null;

var plateNodes    = [];
var uprightNodes  = [];

var custCache     = {};
var custGroups    = [];
var selectedOpts  = {};
var qty           = 1;
var custReqSeq    = 0;
var addBusy       = false;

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
    var diff = ((toDeg - fromDeg) % 360 + 540) % 360 - 180;
    return diff;
}

// ── Layout & Camera Math ─────────────────────────────────────
function calcLayout() {
    var W = showcase.clientWidth || window.innerWidth;
    var isMobile = W <= 900;
    var stageW = stage.clientWidth || W;
    var stageH = stage.clientHeight || (isMobile ? 340 : 720);

    var size, cx, cy, activeAngleRad, ringRatio, plateSize, targetX, targetY, targetPlate, zoomScale;

    if (!isMobile) {
        activeAngleRad = Math.PI; // 9 o'clock facing left editorial panel
        size = Math.round(Math.max(540, Math.min(stageH * 1.32, stageW * 0.80, 1260)));
        cx = stageW > 1500 ? stageW * 0.81 : stageW * 0.87;
        cy = stageH * 0.50;
        ringRatio = 0.345;
        targetX = stageW > 1500 ? stageW * 0.66 : stageW * 0.70;
        targetY = stageH * 0.50;
        targetPlate = Math.min(stageH * 0.58, stageW * 0.33, 490);
    } else {
        activeAngleRad = -Math.PI / 2; // 12 o'clock rising from bottom
        size = Math.round(Math.max(360, Math.min(stageW * 1.32, 680)));
        cx = stageW * 0.50;
        cy = stageH + size * 0.16;
        ringRatio = 0.36;
        targetX = stageW * 0.50;
        targetY = stageH * 0.50;
        targetPlate = Math.min(stageH * 0.78, stageW * 0.58, 300);
    }

    var ringR = Math.round(size * ringRatio);
    var basePlate = Math.round(size * (isMobile ? 0.27 : 0.235));
    if (N >= 2) {
        var chord = 2 * ringR * Math.sin(Math.PI / N);
        plateSize = Math.round(Math.max(76, Math.min(basePlate, chord * 0.86)));
    } else {
        plateSize = Math.round(Math.max(120, Math.min(size * 0.34, 290)));
    }

    zoomScale = Math.max(isMobile ? 1.25 : 1.48, Math.min(2.25, targetPlate / plateSize));

    var localX = Math.cos(activeAngleRad) * ringR;
    var localY = Math.sin(activeAngleRad) * ringR;
    var zoomDx = (targetX - cx) - localX * zoomScale;
    var zoomDy = (targetY - cy) - localY * zoomScale;

    layout = {
        isMobile: isMobile,
        stageW: stageW,
        stageH: stageH,
        size: size,
        ringR: ringR,
        plateSize: plateSize,
        cx: cx,
        cy: cy,
        activeAngleRad: activeAngleRad,
        zoomScale: zoomScale,
        zoomDx: zoomDx,
        zoomDy: zoomDy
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
    applyCameraTransform();
    applyWheelRotation(rotDeg);
    applyTilt();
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
        slot.setAttribute('aria-label', 'Inspect ' + item.name);

        var shadow = document.createElement('div');
        shadow.className = 'ts-plate-shadow';
        shadow.setAttribute('aria-hidden', 'true');

        var upright = document.createElement('div');
        upright.className = 'ts-plate-upright';

        var plate = document.createElement('div');
        plate.className = 'ts-plate';

        if (item.img) {
            var img = document.createElement('img');
            img.src = item.img;
            img.alt = item.name;
            img.draggable = false;
            img.loading = i < 4 ? 'eager' : 'lazy';
            plate.appendChild(img);
        } else {
            var ph = document.createElement('div');
            ph.className = 'ts-emoji';
            ph.setAttribute('aria-hidden', 'true');
            ph.textContent = item.emoji;
            plate.appendChild(ph);
        }

        var glaze = document.createElement('span');
        glaze.className = 'ts-plate-glaze';
        glaze.setAttribute('aria-hidden', 'true');
        plate.appendChild(glaze);

        var label = document.createElement('span');
        label.className = 'ts-plate-label';
        label.textContent = item.name;

        upright.appendChild(shadow);
        upright.appendChild(plate);
        upright.appendChild(label);
        slot.appendChild(upright);
        itemsEl.appendChild(slot);

        slot.addEventListener('pointerenter', function() {
            isHoverPlate = true;
        });
        slot.addEventListener('pointerleave', function() {
            isHoverPlate = false;
        });
        slot.addEventListener('click', function(e) {
            e.stopPropagation();
            if (pointerMoved > 8) return;
            openDetail(i);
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

function applyCameraTransform() {
    if (isZoomed) {
        camera.style.transform =
            'translate3d(' + layout.zoomDx.toFixed(1) + 'px, ' + layout.zoomDy.toFixed(1) + 'px, 0) scale(' + layout.zoomScale.toFixed(4) + ')';
    } else {
        camera.style.transform = 'translate3d(0px, 0px, 0px) scale(1)';
    }
}

function applyTilt() {
    if (layout.isMobile || isZoomed || prefersReduced) {
        tableTilt.style.transform = 'rotateX(0deg) rotateY(0deg)';
    } else {
        tableTilt.style.transform =
            'rotateX(' + (7.5 + tiltY).toFixed(2) + 'deg) rotateY(' + (-4.5 + tiltX).toFixed(2) + 'deg)';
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
        rotDeg += diff * 0.105;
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
    setActiveDish(normalized, !!opts.forceDetailRefresh);
}

function setActiveDish(idx, forceRefresh) {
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

    if (!changed && !forceRefresh) return;

    var item = ITEMS[idx];
    clearTimeout(swapTimer);

    var applyText = function() {
        if (elCourseNum) elCourseNum.textContent = String(idx + 1);
        if (elName) elName.innerHTML = formatTitleHtml(item.name);
        if (elCat) elCat.textContent = item.category;
        if (elDesc) elDesc.textContent = item.desc || 'Select this dish on the table to customize and order.';
        if (elPrice) elPrice.textContent = 'Birr ' + item.price;

        if (elDetailCourseNum) elDetailCourseNum.textContent = String(idx + 1);
        if (elDetailName) elDetailName.innerHTML = formatTitleHtml(item.name);
        if (elDetailDesc) elDetailDesc.textContent = item.desc || 'Freshly prepared to order.';
        if (elDetailCat) elDetailCat.textContent = item.category;
        if (elDetailBasePrice) elDetailBasePrice.textContent = 'Birr ' + item.price;
        if (viewFullLink) viewFullLink.href = '/menu.php?search=' + encodeURIComponent(item.name);

        overviewCopy.classList.remove('is-swapping');
        detailCopy.classList.remove('is-swapping');
    };

    if (prefersReduced || !changed) {
        applyText();
    } else {
        overviewCopy.classList.add('is-swapping');
        detailCopy.classList.add('is-swapping');
        swapTimer = setTimeout(applyText, 190);
    }

    if (isZoomed) {
        resetOrderState();
        loadCustomizations(idx);
    }
}

// ── Overview <-> Zoomed Detail Mode ──────────────────────────
function openDetail(idx) {
    if (typeof idx === 'number') {
        var normalized = ((idx % N) + N) % N;
        var needLoad = !isZoomed || normalized !== currentIndex;
        isZoomed = true;
        showcase.dataset.mode = 'detail';
        showcase.classList.add('is-zoomed');
        overviewView.setAttribute('aria-hidden', 'true');
        detailView.setAttribute('aria-hidden', 'false');
        goToIndex(normalized, { forceDetailRefresh: needLoad });
    } else {
        isZoomed = true;
        showcase.dataset.mode = 'detail';
        showcase.classList.add('is-zoomed');
        overviewView.setAttribute('aria-hidden', 'true');
        detailView.setAttribute('aria-hidden', 'false');
        resetOrderState();
        loadCustomizations(currentIndex);
    }

    applyCameraTransform();
    applyTilt();
    stopAutoLoop();
    setTimeout(function() { if (isZoomed && backBtn) backBtn.focus({ preventScroll: true }); }, 120);
}

function closeDetail() {
    if (!isZoomed) return;
    isZoomed = false;
    showcase.dataset.mode = 'overview';
    showcase.classList.remove('is-zoomed');
    overviewView.setAttribute('aria-hidden', 'false');
    detailView.setAttribute('aria-hidden', 'true');
    applyCameraTransform();
    applyTilt();
    if (autoEnabled) startAutoLoop();
}

// ── Polar Pointer Drag with Inertia ──────────────────────────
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
    if (e.button !== 0 && e.pointerType === 'mouse') return;
    if (isZoomed && !e.target.closest('.ts-item')) return;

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
        if (ni !== currentIndex) setActiveDish(ni, false);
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
        setActiveDish(ni, false);
    }
}

stage.addEventListener('pointerup', finishDrag);
stage.addEventListener('pointercancel', finishDrag);

// Click empty backdrop in zoomed mode returns to overview
stage.addEventListener('click', function(e) {
    if (isZoomed && pointerMoved <= 8 && !e.target.closest('.ts-item')) {
        closeDetail();
    }
});

// ── Wheel Scrolling (horizontal anywhere; vertical on table) ─
showcase.addEventListener('wheel', function(e) {
    if (N <= 1) return;
    if (e.target.closest('.ts-view-detail')) return;
    var horiz = Math.abs(e.deltaX) > Math.abs(e.deltaY);
    var overTable = !!e.target.closest('.ts-table');
    if (!horiz && !overTable && !isZoomed) return;

    var rawDelta = horiz ? e.deltaX : e.deltaY;
    if (Math.abs(rawDelta) < 0.5) return;

    // Allow normal page scroll at edges when scrolling vertically in overview
    if (!horiz && !isZoomed) {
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
    if (ni !== currentIndex) setActiveDish(ni, false);

    clearTimeout(wheelTimer);
    wheelTimer = setTimeout(function() {
        goToIndex(nearestIndex(rotDeg));
    }, 150);
}, { passive: false });

// ── Subtle 3D Mouse Tilt Parallax (desktop overview) ─────────
showcase.addEventListener('pointermove', function(e) {
    if (layout.isMobile || isZoomed || isDragging || prefersReduced) return;
    var rect = showcase.getBoundingClientRect();
    var nx = (e.clientX - rect.left) / rect.width - 0.5;
    var ny = (e.clientY - rect.top) / rect.height - 0.5;
    tiltTargetX = nx * 6.5;
    tiltTargetY = -ny * 5.0;
    if (!tiltRaf) {
        tiltRaf = requestAnimationFrame(stepTilt);
    }
});

showcase.addEventListener('pointerleave', function() {
    tiltTargetX = 0;
    tiltTargetY = 0;
    if (!tiltRaf && !layout.isMobile && !isZoomed && !prefersReduced) {
        tiltRaf = requestAnimationFrame(stepTilt);
    }
});

function stepTilt() {
    tiltX += (tiltTargetX - tiltX) * 0.08;
    tiltY += (tiltTargetY - tiltY) * 0.08;
    applyTilt();
    if (Math.abs(tiltTargetX - tiltX) > 0.02 || Math.abs(tiltTargetY - tiltY) > 0.02) {
        tiltRaf = requestAnimationFrame(stepTilt);
    } else {
        tiltRaf = null;
    }
}

// ── Auto-turn toggle ─────────────────────────────────────────
function startAutoLoop() {
    stopAutoLoop();
    if (!autoEnabled || N <= 1 || isZoomed) return;
    autoTimer = setInterval(function() {
        if (document.hidden || isDragging || isHoverPlate || isZoomed) return;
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
if (inspectBtn) inspectBtn.addEventListener('click', function() { openDetail(currentIndex); });
if (backBtn) backBtn.addEventListener('click', closeDetail);

if (prevBtn) prevBtn.addEventListener('click', function() { goToIndex(currentIndex - 1); });
if (nextBtn) nextBtn.addEventListener('click', function() { goToIndex(currentIndex + 1); });
if (detailPrevBtn) detailPrevBtn.addEventListener('click', function() { goToIndex(currentIndex - 1); });
if (detailNextBtn) detailNextBtn.addEventListener('click', function() { goToIndex(currentIndex + 1); });

progressBtns.forEach(function(btn) {
    btn.addEventListener('click', function() {
        goToIndex(parseInt(btn.dataset.idx, 10));
    });
});
detailProgBtns.forEach(function(btn) {
    btn.addEventListener('click', function() {
        goToIndex(parseInt(btn.dataset.idx, 10));
    });
});

document.addEventListener('keydown', function(e) {
    var tag = (e.target && e.target.tagName) || '';
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;

    if (e.key === 'Escape' && isZoomed) {
        e.preventDefault();
        closeDetail();
        return;
    }
    if (!isZoomed) {
        var r = showcase.getBoundingClientRect();
        var inView = r.bottom > 100 && r.top < window.innerHeight - 100;
        if (!inView) return;
    }
    if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
        if (isZoomed || document.activeElement === showcase || showcase.contains(document.activeElement)) {
            e.preventDefault();
            goToIndex(currentIndex + 1);
        }
    } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
        if (isZoomed || document.activeElement === showcase || showcase.contains(document.activeElement)) {
            e.preventDefault();
            goToIndex(currentIndex - 1);
        }
    } else if (e.key === 'Enter' && !isZoomed && document.activeElement === showcase) {
        e.preventDefault();
        openDetail(currentIndex);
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

        // Client-side required/min check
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
    }, 100);
});

// ── Init ─────────────────────────────────────────────────────
showcase.setAttribute('tabindex', '0');
calcLayout();
buildPlates();
applyLayout();
setActiveDish(0, false);

})();
</script>
<?php endif; ?>

</body>
</html>
