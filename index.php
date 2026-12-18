<?php
// ============================================================
// MenuQR - Customer Homepage with 360° Food Showcase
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

// ── Carousel items: up to 8 available items (image first) ──
$showcaseStmt = $pdo->query(
    "SELECT m.id, m.food_name, m.description, m.price, m.image, m.category_id,
            c.category_name
     FROM menu_items m
     JOIN categories c ON c.id = m.category_id
     WHERE m.availability = 1
     ORDER BY (m.image IS NOT NULL AND m.image != '') DESC,
              m.created_at DESC
     LIMIT 8"
);
$showcaseItems = $showcaseStmt->fetchAll();

// Emoji fallback icons for items without images
$catEmojis = ['drink'=>'🥤','juice'=>'🧃','coffee'=>'☕','burger'=>'🍔',
              'pizza'=>'🍕','pasta'=>'🍝','salad'=>'🥗','dessert'=>'🍰',
              'chicken'=>'🍗','beef'=>'🥩','soup'=>'🍜','default'=>'🍽️'];
function categoryEmoji(string $cat): string {
    global $catEmojis;
    $cat = strtolower($cat);
    foreach ($catEmojis as $key => $emoji) {
        if (str_contains($cat, $key)) return $emoji;
    }
    return $catEmojis['default'];
}

// ── Sections below the carousel ────────────────────────────
$catStmt = $pdo->query(
    "SELECT c.id, c.category_name, COUNT(m.id) AS item_count
     FROM categories c
     INNER JOIN menu_items m ON m.category_id = c.id AND m.availability = 1
     GROUP BY c.id ORDER BY c.category_name ASC"
);
$categories = $catStmt->fetchAll();

// Personalised or popular recommendations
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
     FROM menu_items m
     JOIN categories c ON c.id = m.category_id
     WHERE m.availability = 1
     ORDER BY m.created_at DESC, m.id DESC
     LIMIT 6"
);
$featuredItems = $featuredStmt->fetchAll();

$catIcons = ['🍔','🍕','🌮','🍜','🥗','🍣','🥩','🍰','🥤','☕','🍺','🍷'];

// Reusable food card renderer
function renderCard(array $item, string $baseDir, bool $showReason = false): void
{
    $imgFile = $item['image'] ?? '';
    $hasImg  = $imgFile && file_exists($baseDir . '/uploads/menu/' . $imgFile);
    $reason  = $item['rec_reason'] ?? '';
    ?>
    <div class="food-card food-card-clickable" onclick="window.location='/menu.php'">
        <div class="food-card-img-wrap">
            <?php if ($hasImg): ?>
                <img class="food-card-img"
                     src="/uploads/menu/<?= htmlspecialchars($imgFile, ENT_QUOTES, 'UTF-8') ?>"
                     alt="<?= htmlspecialchars($item['food_name'], ENT_QUOTES, 'UTF-8') ?>"
                     loading="lazy">
            <?php else: ?>
                <div class="food-card-placeholder">
                    <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                </div>
            <?php endif; ?>
            <span class="food-card-cat"><?= htmlspecialchars($item['category_name'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php if ($showReason && $reason && $reason !== 'popular'): ?>
                <span class="rec-reason-badge"><?= recReasonLabel($reason) ?></span>
            <?php endif; ?>
        </div>
        <div class="food-card-body">
            <div class="food-card-name"><?= htmlspecialchars($item['food_name'], ENT_QUOTES, 'UTF-8') ?></div>
            <div class="food-card-desc">
                <?= $item['description']
                    ? htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8')
                    : '<em>No description.</em>' ?>
            </div>
        </div>
        <div class="food-card-footer">
            <span class="food-price">Birr <?= number_format((float)$item['price'], 2) ?></span>
            <a href="/menu.php" class="btn-add-cart" onclick="event.stopPropagation()">
                <svg viewBox="0 0 24 24"><path d="M11 9h2V6h3V4h-3V1h-2v3H8v2h3v3zm-4 9c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2zM7.17 14.75L7.2 15H19v-2H8.52L7 5H2V7h3.4l2.17 7.75z"/></svg>
                Add
            </a>
        </div>
    </div>
    <?php
}

// Build showcase data array for JS (safe JSON)
$showcaseData = array_map(function($item) {
    $imgFile = $item['image'] ?? '';
    $hasImg  = $imgFile && file_exists(__DIR__ . '/uploads/menu/' . $imgFile);
    return [
        'id'       => (int)$item['id'],
        'name'     => $item['food_name'],
        'category' => $item['category_name'],
        'price'    => number_format((float)$item['price'], 2),
        'desc'     => $item['description'] ?? '',
        'img'      => $hasImg ? '/uploads/menu/' . $imgFile : '',
        'emoji'    => categoryEmoji($item['category_name']),
        'url'      => '/menu.php?search=' . urlencode($item['food_name']),
    ];
}, $showcaseItems);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MenuQR – Scan. Order. Enjoy.</title>
    <meta name="description" content="Browse our digital menu, save favorites, and place orders online.">
</head>
<body>

<?php require_once __DIR__ . '/customer/includes/header.php'; ?>

<!-- =========================================================
     360° FOOD SHOWCASE HERO
     ========================================================= -->
<?php if (!empty($showcaseItems)): ?>
<section class="showcase-section" id="showcaseSection">

    <!-- Heading -->
    <div class="showcase-header">
        <h1>Welcome to <span>MenuQR</span></h1>
        <p>Scan. Order. Enjoy. — Drag to explore our menu.</p>
        <div class="showcase-cta">
            <a href="/menu.php" class="btn btn-primary">
                <svg viewBox="0 0 24 24" style="width:16px;height:16px;fill:currentColor">
                    <path d="M8.1 13.34l2.83-2.83L3.91 3.5c-1.56 1.56-1.56 4.08 0 5.66l4.19 4.18zm6.78-1.81c1.53.71 3.68.21 5.27-1.38 1.91-1.91 2.28-4.65.81-6.12-1.46-1.46-4.2-1.1-6.12.81-1.59 1.59-2.09 3.74-1.38 5.27L3.7 19.87l1.41 1.41L12 14.41l6.88 6.88 1.41-1.41L13.41 13l1.47-1.47z"/>
                </svg>
                Full Menu
            </a>
            <?php if (!$loggedIn): ?>
            <a href="/register.php" class="btn btn-outline-white">Create Account</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- 3D Carousel -->
    <div class="carousel-outer" id="carouselOuter">
        <div class="carousel-stage" id="carouselStage">
            <?php foreach ($showcaseItems as $idx => $item):
                $imgFile = $item['image'] ?? '';
                $hasImg  = $imgFile && file_exists(__DIR__ . '/uploads/menu/' . $imgFile);
            ?>
            <div class="c-item" data-index="<?= $idx ?>">
                <div class="c-card" onclick="openDrawer(<?= $idx ?>)">
                    <?php if ($hasImg): ?>
                        <img class="c-img"
                             src="/uploads/menu/<?= htmlspecialchars($imgFile, ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($item['food_name'], ENT_QUOTES, 'UTF-8') ?>"
                             draggable="false">
                    <?php else: ?>
                        <div class="c-ph"><?= categoryEmoji($item['category_name']) ?></div>
                    <?php endif; ?>
                    <div class="c-info">
                        <div class="c-cat"><?= htmlspecialchars($item['category_name'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="c-name"><?= htmlspecialchars($item['food_name'], ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="c-price">Birr <?= number_format((float)$item['price'], 2) ?></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Controls: prev, dots, next -->
    <div class="carousel-controls">
        <button class="c-btn" id="cPrev" aria-label="Previous item">
            <svg viewBox="0 0 24 24"><path d="M15.41 7.41L14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>
        </button>
        <div class="c-dots" id="cDots"></div>
        <button class="c-btn" id="cNext" aria-label="Next item">
            <svg viewBox="0 0 24 24"><path d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>
        </button>
    </div>

    <p class="drag-hint">
        <svg viewBox="0 0 24 24"><path d="M10.5 1.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zm0 7C7.46 8.5 5 10.96 5 14v7h2v-7a3.5 3.5 0 0 1 2.5-3.35V21h2V10.65A3.5 3.5 0 0 1 14 14v7h2v-7c0-3.04-2.46-5.5-5.5-5.5z"/></svg>
        Drag or swipe to rotate · Click an item for details
    </p>

    <!-- Search bar inside showcase -->
    <form class="showcase-search" method="GET" action="/menu.php" style="margin-top:1.25rem;">
        <input type="text" name="search" placeholder="Search for a dish or drink…" autocomplete="off">
        <button type="submit">
            <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0016 9.5 6.5 6.5 0 109.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
            Search
        </button>
    </form>

</section>

<!-- Detail drawer (slide-up panel) -->
<div class="drawer-overlay" id="drawerOverlay" onclick="closeDrawer()"></div>
<div class="detail-drawer" id="detailDrawer">
    <div class="drawer-handle"></div>
    <div id="drawerContent"></div>
</div>

<?php else: ?>
<!-- Fallback hero when no items exist yet -->
<section class="hero-section">
    <div class="hero-logo-mark">
        <svg viewBox="0 0 24 24"><path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zM13 3h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 13h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm8 0h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm-4 4h2v2h-2v-2zm2 0h2v2h-2v-2zm2 0h2v2h-2v-2z"/></svg>
    </div>
    <h1>MenuQR</h1>
    <p class="tagline">Scan. Order. Enjoy.</p>
    <div class="hero-cta">
        <a href="/menu.php" class="btn btn-primary">View Menu</a>
    </div>
    <form class="hero-search" method="GET" action="/menu.php">
        <input type="text" name="search" placeholder="Search for a dish or drink…" autocomplete="off">
        <button type="submit">
            <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0016 9.5 6.5 6.5 0 109.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
            Search
        </button>
    </form>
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
            <div class="cat-card-count"><?= (int)$cat['item_count'] ?> item<?= $cat['item_count'] != 1 ? 's' : '' ?></div>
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
        <?php foreach ($recommendedItems as $item): ?>
            <?php renderCard($item, __DIR__, $isPersonalised); ?>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Popular (for logged-in users) -->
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
        <?php foreach ($popularItems as $item): ?>
            <?php renderCard($item, __DIR__, false); ?>
        <?php endforeach; ?>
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
        <?php foreach ($featuredItems as $item): ?>
            <?php renderCard($item, __DIR__, false); ?>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php if (empty($recommendedItems) && empty($featuredItems)): ?>
<div class="section" style="text-align:center; padding:5rem 1.5rem;">
    <p style="font-size:3rem; margin-bottom:1rem;">🍽️</p>
    <h3 style="font-size:1.3rem; font-weight:700; color:var(--text); margin-bottom:.5rem;">Menu coming soon</h3>
    <p style="color:var(--text-sec);">We're still adding items. Check back shortly!</p>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/customer/includes/footer.php'; ?>

<!-- =========================================================
     360° CAROUSEL JAVASCRIPT
     ========================================================= -->
<?php if (!empty($showcaseItems)): ?>
<script>
(function() {
    'use strict';

    // Item data injected from PHP
    var ITEMS  = <?= json_encode($showcaseData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var N      = ITEMS.length;
    if (N === 0) return;

    var stage    = document.getElementById('carouselStage');
    var outer    = document.getElementById('carouselOuter');
    var dotsWrap = document.getElementById('cDots');
    var drawer   = document.getElementById('detailDrawer');
    var overlay  = document.getElementById('drawerOverlay');

    // ── Layout: place items on a circle ──────────────────
    var isMobile = window.innerWidth < 480;
    var isTablet = window.innerWidth < 768;
    var radius   = isMobile ? 200 : isTablet ? 280 : 380;
    var angleStep = 360 / N;

    var cItems = stage.querySelectorAll('.c-item');
    cItems.forEach(function(el, i) {
        var angle = angleStep * i;
        el.style.transform =
            'rotateY(' + angle + 'deg) translateZ(' + radius + 'px)';
    });

    // ── Dots ─────────────────────────────────────────────
    for (var i = 0; i < N; i++) {
        var dot = document.createElement('span');
        dot.className = 'c-dot' + (i === 0 ? ' active' : '');
        dot.dataset.i = i;
        dot.addEventListener('click', function() { goTo(parseInt(this.dataset.i)); });
        dotsWrap.appendChild(dot);
    }

    // ── State ─────────────────────────────────────────────
    var currentAngle  = 0;   // current stage rotation in degrees
    var targetAngle   = 0;   // animation target
    var currentIndex  = 0;
    var isDragging    = false;
    var dragStartX    = 0;
    var dragStartAngle = 0;
    var autoTimer;
    var animRAF;

    // ── Smooth animation ──────────────────────────────────
    function animate() {
        var diff = targetAngle - currentAngle;
        if (Math.abs(diff) > 0.05) {
            currentAngle += diff * 0.12;   // ease-out factor
            applyRotation(currentAngle);
            animRAF = requestAnimationFrame(animate);
        } else {
            currentAngle = targetAngle;
            applyRotation(currentAngle);
        }
    }

    function applyRotation(deg) {
        stage.style.transform = 'rotateY(' + deg + 'deg)';
        // Update active index from angle
        var idx = Math.round(-deg / angleStep);
        idx = ((idx % N) + N) % N;
        if (idx !== currentIndex) {
            currentIndex = idx;
            updateDots();
            updateFocus();
        }
    }

    function goTo(idx) {
        // Find shortest rotation path
        var target = -idx * angleStep;
        // Normalise to avoid spinning more than half-way
        var diff = target - targetAngle;
        while (diff >  180) diff -= 360;
        while (diff < -180) diff += 360;
        targetAngle = targetAngle + diff;
        cancelAnimationFrame(animRAF);
        animate();
    }

    function updateDots() {
        dotsWrap.querySelectorAll('.c-dot').forEach(function(d, i) {
            d.classList.toggle('active', i === currentIndex);
        });
    }

    function updateFocus() {
        cItems.forEach(function(el, i) {
            el.classList.toggle('focused', i === currentIndex);
        });
    }

    // ── Auto-rotate ───────────────────────────────────────
    function startAuto() {
        stopAuto();
        // Skip auto-rotate on mobile to save battery
        if (window.innerWidth < 480) return;
        autoTimer = setInterval(function() {
            goTo((currentIndex + 1) % N);
        }, 3200);
    }
    function stopAuto() { clearInterval(autoTimer); }

    // ── Prev / Next buttons ───────────────────────────────
    document.getElementById('cPrev').addEventListener('click', function() {
        stopAuto();
        goTo((currentIndex - 1 + N) % N);
        startAuto();
    });
    document.getElementById('cNext').addEventListener('click', function() {
        stopAuto();
        goTo((currentIndex + 1) % N);
        startAuto();
    });

    // ── Mouse drag ────────────────────────────────────────
    outer.addEventListener('mousedown', function(e) {
        if (e.target.closest('.c-btn')) return;
        isDragging    = true;
        dragStartX    = e.clientX;
        dragStartAngle = targetAngle;
        stopAuto();
        e.preventDefault();
    });

    window.addEventListener('mousemove', function(e) {
        if (!isDragging) return;
        var dx = e.clientX - dragStartX;
        // 1 px drag = 0.4 deg rotation (tune for feel)
        targetAngle = dragStartAngle + dx * 0.4;
        currentAngle = targetAngle;
        applyRotation(currentAngle);
    });

    window.addEventListener('mouseup', function(e) {
        if (!isDragging) return;
        isDragging = false;
        // Snap to nearest item
        var nearest = Math.round(-targetAngle / angleStep);
        goTo(((nearest % N) + N) % N);
        startAuto();
    });

    // ── Touch swipe ───────────────────────────────────────
    outer.addEventListener('touchstart', function(e) {
        if (e.target.closest('.c-btn')) return;
        dragStartX     = e.touches[0].clientX;
        dragStartAngle = targetAngle;
        stopAuto();
    }, { passive: true });

    outer.addEventListener('touchmove', function(e) {
        var dx = e.touches[0].clientX - dragStartX;
        targetAngle = dragStartAngle + dx * 0.5;
        currentAngle = targetAngle;
        applyRotation(currentAngle);
    }, { passive: true });

    outer.addEventListener('touchend', function() {
        var nearest = Math.round(-targetAngle / angleStep);
        goTo(((nearest % N) + N) % N);
        startAuto();
    });

    // ── Detail drawer ─────────────────────────────────────
    window.openDrawer = function(idx) {
        var item = ITEMS[idx];
        if (!item) return;

        var imgHtml = item.img
            ? '<img class="drawer-img" src="' + escH(item.img) + '" alt="' + escH(item.name) + '">'
            : '<div class="drawer-ph">' + item.emoji + '</div>';

        document.getElementById('drawerContent').innerHTML =
            '<div class="drawer-inner">' +
                imgHtml +
                '<div class="drawer-body">' +
                    '<div class="drawer-cat">'  + escH(item.category) + '</div>' +
                    '<div class="drawer-name">' + escH(item.name) + '</div>' +
                    '<div class="drawer-desc">' + escH(item.desc || 'No description available.') + '</div>' +
                    '<div class="drawer-price">Birr ' + item.price + '</div>' +
                    '<div class="drawer-actions">' +
                        '<a class="btn-drawer-primary" href="' + escH(item.url) + '">' +
                            '<svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>' +
                            'View &amp; Order' +
                        '</a>' +
                        '<button class="btn-drawer-close" onclick="closeDrawer()">Close</button>' +
                    '</div>' +
                '</div>' +
            '</div>';

        drawer.classList.add('open');
        overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
        stopAuto();
    };

    window.closeDrawer = function() {
        drawer.classList.remove('open');
        overlay.classList.remove('active');
        document.body.style.overflow = '';
        startAuto();
    };

    // Close drawer with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') window.closeDrawer();
    });

    // Safe HTML escape
    function escH(str) {
        var d = document.createElement('div');
        d.appendChild(document.createTextNode(String(str)));
        return d.innerHTML;
    }

    // ── Init ──────────────────────────────────────────────
    updateDots();
    updateFocus();
    startAuto();

    // Recalculate radius on resize
    window.addEventListener('resize', function() {
        var w = window.innerWidth;
        radius = w < 480 ? 200 : w < 768 ? 280 : 380;
        cItems.forEach(function(el, i) {
            var angle = angleStep * i;
            el.style.transform =
                'rotateY(' + angle + 'deg) translateZ(' + radius + 'px)';
        });
    });

})();
</script>
<?php endif; ?>

</body>
</html>
