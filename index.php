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
        'desc'     => $item['description'] ?? '',
        'img'      => $hasImg ? '/uploads/menu/' . $img : '',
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
</head>
<body>

<?php require_once __DIR__ . '/customer/includes/header.php'; ?>

<!-- =========================================================
     SPLIT SHOWCASE — left: dish info  |  right: 3D table
     ========================================================= -->
<?php if (!empty($tableItems)): ?>
<section class="ts-showcase" id="tsShowcase">

    <!-- LEFT PANEL: dish information driven by active item -->
    <div class="ts-left" id="tsLeft">

        <!-- Course counter -->
        <div class="ts-course" id="tsCourse">
            <span class="ts-course-dot"></span>
            Course <span id="tsCourseNum">1</span> of <?= count($tableItems) ?>
        </div>

        <!-- Dish name — large display text -->
        <h1 class="ts-dish-name" id="tsDishName">
            <?= htmlspecialchars($tableItems[0]['food_name'], ENT_QUOTES, 'UTF-8') ?>
        </h1>

        <!-- Category -->
        <div class="ts-dish-cat" id="tsDishCat">
            <?= htmlspecialchars($tableItems[0]['category_name'], ENT_QUOTES, 'UTF-8') ?>
        </div>

        <!-- Description -->
        <p class="ts-dish-desc" id="tsDishDesc">
            <?= htmlspecialchars($tableItems[0]['description'] ?? 'Tap the dish on the table for details.', ENT_QUOTES, 'UTF-8') ?>
        </p>

        <!-- Price -->
        <div class="ts-dish-price" id="tsDishPrice">
            Birr <?= number_format((float)$tableItems[0]['price'], 2) ?>
        </div>

        <!-- Action buttons -->
        <div class="ts-left-actions">
            <button class="ts-btn-order" id="tsOrderBtn"
                    onclick="openPanel(currentIndex)">
                View &amp; Order
            </button>
            <a class="ts-btn-menu" href="/menu.php">
                Full Menu →
            </a>
        </div>

        <!-- Drag hint at bottom left -->
        <div class="ts-drag-hint">
            <svg viewBox="0 0 24 24"><path d="M10 9V5l-7 7 7 7v-4.1c5 0 8.5 1.6 11 5.1-1-5-4-10-11-11z"/></svg>
            Drag or swipe the table to explore
        </div>

    </div>

    <!-- RIGHT PANEL: 3D rotating table -->
    <div class="ts-right">
        <div class="ts-scene" id="tsScene">
            <div class="ts-group" id="tsGroup">
                <div class="ts-table" id="tsTable">
                    <div class="ts-rim"></div>
                    <div class="ts-surface"></div>
                    <div class="ts-center-ring"></div>
                    <div id="tsItems"></div>
                </div>
            </div>
        </div>
    </div>

</section>

<!-- Detail panel (slide-up drawer) -->
<div class="ts-overlay" id="tsOverlay"></div>
<div class="ts-panel"   id="tsPanel">
    <div class="ts-handle"></div>
    <div class="ts-panel-inner" id="tsPanelContent"></div>
</div>

<?php else: ?>
<!-- Fallback when menu is empty -->
<section style="min-height:60vh;display:flex;align-items:center;justify-content:center;background:#08080f;color:#fff;text-align:center;padding:3rem 1.5rem;">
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
     3D TABLE JAVASCRIPT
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

// ── DOM refs ─────────────────────────────────────────────────
var scene    = document.getElementById('tsScene');
var group    = document.getElementById('tsGroup');
var tableEl  = document.getElementById('tsTable');
var itemsEl  = document.getElementById('tsItems');
var overlay  = document.getElementById('tsOverlay');
var panel    = document.getElementById('tsPanel');
var content  = document.getElementById('tsPanelContent');

// Left panel refs
var elCourseNum = document.getElementById('tsCourseNum');
var elName      = document.getElementById('tsDishName');
var elCat       = document.getElementById('tsDishCat');
var elDesc      = document.getElementById('tsDishDesc');
var elPrice     = document.getElementById('tsDishPrice');

// ── Layout ───────────────────────────────────────────────────
function tableSize() {
    var w = window.innerWidth;
    // On desktop the table occupies ~55% of viewport width
    var half = window.innerWidth > 768 ? w * 0.52 : w * 0.9;
    var h    = window.innerHeight * 0.75;
    var base = Math.min(half, h);
    if (w < 480)  return Math.min(base, 320);
    if (w < 768)  return Math.min(base, 420);
    if (w < 1100) return Math.min(base, 520);
    return Math.min(base, 620);
}

var SIZE, PLATE_SIZE, RING_R;
function calcLayout() {
    SIZE       = tableSize();
    PLATE_SIZE = Math.round(SIZE * 0.21);
    RING_R     = 0.355;
}
calcLayout();

function applySize() {
    tableEl.style.width    = SIZE + 'px';
    tableEl.style.height   = SIZE + 'px';
    tableEl.style.marginLeft = (-SIZE/2) + 'px';
    tableEl.style.marginTop  = (-SIZE/2) + 'px';
    tableEl.style.position   = 'relative';
}

// ── Build plates ─────────────────────────────────────────────
function buildItems() {
    itemsEl.innerHTML = '';
    var step       = (2 * Math.PI) / N;
    var startAngle = -Math.PI / 2;

    ITEMS.forEach(function(item, i) {
        var angle = startAngle + step * i;
        var r     = (SIZE / 2) * RING_R;
        var x     = SIZE/2 + r * Math.cos(angle) - PLATE_SIZE/2;
        var y     = SIZE/2 + r * Math.sin(angle) - PLATE_SIZE/2;

        var el    = document.createElement('div');
        el.className     = 'ts-item';
        el.dataset.index = i;
        el.style.left    = Math.round(x) + 'px';
        el.style.top     = Math.round(y) + 'px';
        el.style.width   = PLATE_SIZE + 'px';

        var plate = document.createElement('div');
        plate.className  = 'ts-plate';
        plate.style.width  = PLATE_SIZE + 'px';
        plate.style.height = PLATE_SIZE + 'px';

        if (item.img) {
            var img = document.createElement('img');
            img.src       = item.img;
            img.alt       = item.name;
            img.loading   = 'lazy';
            img.draggable = false;
            img.style.webkitUserDrag = 'none';
            plate.appendChild(img);
        } else {
            var ph = document.createElement('div');
            ph.className   = 'ts-emoji';
            ph.textContent = item.emoji;
            plate.appendChild(ph);
        }

        var label = document.createElement('div');
        label.className   = 'ts-label';
        label.textContent = item.name;

        el.appendChild(plate);
        el.appendChild(label);
        itemsEl.appendChild(el);

        // Tap — only if not a drag
        el.addEventListener('click', function(e) {
            e.stopPropagation();
            if (dragDist > 8) return;
            // Snap to this item then open panel
            snapToIndex(i);
            setTimeout(function() { openPanel(i); }, 180);
        });

        el.addEventListener('touchstart', function(e) {
            e.stopPropagation();
            dragDist = 0;
        }, { passive: true });
    });
}

// ── Rotation state ───────────────────────────────────────────
var rotZ       = 0;
var targetRotZ = 0;
var isDragging = false;
var dragStartX = 0;
var dragStartZ = 0;
var dragDist   = 0;
var rafId      = null;
// Track which item is "facing" the left panel
var currentIndex = 0;

function applyRotation(deg) {
    group.style.transform = 'rotateX(26deg) rotateZ(' + deg + 'deg)';
}

// Ease-out snap to a target angle
function animateTo(target) {
    cancelAnimationFrame(rafId);
    (function step() {
        var diff = target - rotZ;
        while (diff >  180) diff -= 360;
        while (diff < -180) diff += 360;
        if (Math.abs(diff) < 0.07) {
            rotZ = target;
            applyRotation(rotZ);
            return;
        }
        rotZ += diff * 0.09;
        applyRotation(rotZ);
        rafId = requestAnimationFrame(step);
    })();
}

// Snap so that item idx is at the "top" (facing viewer)
function snapToIndex(idx) {
    var angleStep = 360 / N;
    var target    = -(idx * angleStep);
    // Find shortest rotation path from current targetRotZ
    var diff = target - targetRotZ;
    while (diff >  180) diff -= 360;
    while (diff < -180) diff += 360;
    targetRotZ = targetRotZ + diff;
    animateTo(targetRotZ);
    setActiveIndex(idx);
}

// Which item index is currently closest to the top
function nearestIndex() {
    var angleStep = 360 / N;
    var normalized = ((-rotZ % 360) + 360) % 360;
    return Math.round(normalized / angleStep) % N;
}

// Update active state and left panel text
function setActiveIndex(idx) {
    if (idx === currentIndex) return;
    currentIndex = idx;

    // Highlight plate
    document.querySelectorAll('.ts-item').forEach(function(el, i) {
        el.classList.toggle('active', i === idx);
    });

    // Animate left panel content out then in
    var item = ITEMS[idx];
    var left = document.getElementById('tsLeft');
    left.classList.add('ts-left-fade');
    setTimeout(function() {
        if (elCourseNum) elCourseNum.textContent = idx + 1;
        if (elName)  elName.textContent  = item.name;
        if (elCat)   elCat.textContent   = item.category;
        if (elDesc)  elDesc.textContent  = item.desc || 'Drag the table to explore more dishes.';
        if (elPrice) elPrice.textContent = 'Birr ' + item.price;
        left.classList.remove('ts-left-fade');
    }, 160);
}

// ── Mouse drag ───────────────────────────────────────────────
scene.addEventListener('mousedown', function(e) {
    if (e.target.closest('.ts-item')) return;
    isDragging  = true;
    dragStartX  = e.clientX;
    dragStartZ  = rotZ;
    dragDist    = 0;
    cancelAnimationFrame(rafId);
    e.preventDefault();
});

window.addEventListener('mousemove', function(e) {
    if (!isDragging) return;
    var dx  = e.clientX - dragStartX;
    dragDist = Math.abs(dx);
    rotZ     = dragStartZ + dx * 0.38;
    targetRotZ = rotZ;
    applyRotation(rotZ);
    // Update left panel live during drag
    var ni = nearestIndex();
    if (ni !== currentIndex) setActiveIndex(ni);
});

window.addEventListener('mouseup', function() {
    if (!isDragging) return;
    isDragging = false;
    // Snap to nearest item
    var ni = nearestIndex();
    snapToIndex(ni);
});

// ── Touch swipe ──────────────────────────────────────────────
scene.addEventListener('touchstart', function(e) {
    if (e.target.closest('.ts-item')) return;
    isDragging  = true;
    dragStartX  = e.touches[0].clientX;
    dragStartZ  = rotZ;
    dragDist    = 0;
    cancelAnimationFrame(rafId);
}, { passive: true });

scene.addEventListener('touchmove', function(e) {
    if (!isDragging) return;
    var dx = e.touches[0].clientX - dragStartX;
    dragDist = Math.abs(dx);
    if (dragDist > 10) e.preventDefault();
    rotZ       = dragStartZ + dx * 0.45;
    targetRotZ = rotZ;
    applyRotation(rotZ);
    var ni = nearestIndex();
    if (ni !== currentIndex) setActiveIndex(ni);
}, { passive: false });

scene.addEventListener('touchend', function() {
    if (!isDragging) return;
    isDragging = false;
    var ni = nearestIndex();
    snapToIndex(ni);
});

// ── Detail panel ─────────────────────────────────────────────
var selectedOpts = {};
var qty          = 1;

window.openPanel = function(idx) {
    var item = ITEMS[idx];
    selectedOpts = {};
    qty          = 1;

    // Mark active
    document.querySelectorAll('.ts-item').forEach(function(el,i){
        el.classList.toggle('active', i===idx);
    });

    var imgHtml = item.img
        ? '<img class="ts-panel-img" src="'+esc(item.img)+'" alt="'+esc(item.name)+'">'
        : '<div class="ts-panel-ph">'+item.emoji+'</div>';

    content.innerHTML =
        '<div class="ts-panel-layout">'+
            imgHtml+
            '<div>'+
                '<div class="ts-panel-cat">'+esc(item.category)+'</div>'+
                '<div class="ts-panel-name">'+esc(item.name)+'</div>'+
                '<div class="ts-panel-desc">'+esc(item.desc||'No description available.')+'</div>'+
                '<div class="ts-panel-price">Birr '+item.price+'</div>'+
            '</div>'+
        '</div>'+
        '<div id="tsCustArea"></div>'+
        '<div class="ts-qty-row">'+
            '<div class="ts-qty">'+
                '<button type="button" onclick="changeQty(-1)">−</button>'+
                '<span id="tsQtyVal">1</span>'+
                '<button type="button" onclick="changeQty(1)">+</button>'+
            '</div>'+
            '<button class="ts-add" id="tsAddBtn" onclick="addToCart('+idx+')">'+
                '<svg viewBox="0 0 24 24"><path d="M11 9h2V6h3V4h-3V1h-2v3H8v2h3v3zm-4 9c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2zM7.17 14.75L7.2 15H19v-2H8.52L7 5H2V7h3.4l2.17 7.75z"/></svg>'+
                'Add to Cart'+
            '</button>'+
        '</div>'+
        '<div class="ts-add-feedback" id="tsAddFb">✓ Added to cart!</div>'+
        '<a class="ts-view-link" href="/menu.php?search='+encodeURIComponent(item.name)+'">View full details →</a>'+
        '<button class="ts-panel-close" onclick="closePanel()">Close ✕</button>';

    overlay.classList.add('open');
    panel.classList.add('open');
    document.body.style.overflow = 'hidden';
    loadCustomizations(idx);
};

function closePanel() {
    panel.classList.remove('open');
    overlay.classList.remove('open');
    document.body.style.overflow = '';
}
overlay.addEventListener('click', closePanel);
document.addEventListener('keydown', function(e){ if(e.key==='Escape') closePanel(); });

window.changeQty = function(d) {
    qty = Math.max(1, Math.min(99, qty+d));
    var el = document.getElementById('tsQtyVal');
    if (el) el.textContent = qty;
};

function loadCustomizations(idx) {
    var item = ITEMS[idx];
    fetch('/user/customize.php?item_id='+item.id)
        .then(function(r){ return r.json(); })
        .then(function(data){
            var area = document.getElementById('tsCustArea');
            if (!area || !data.groups || data.groups.length===0) return;
            var html = '<div class="ts-custom-title">Customise your order</div>';
            data.groups.forEach(function(g){
                html += '<div class="ts-custom-group"><div class="ts-custom-group-name">'+esc(g.name)+(g.is_required?' <span style="color:#e94560">*</span>':'')+'</div><div class="ts-custom-options">';
                g.options.forEach(function(opt){
                    var extra = opt.extra_price>0?' +'+opt.extra_price:'';
                    html += '<span class="ts-opt'+(opt.is_default?' checked':'')+'" data-gid="'+g.id+'" data-oid="'+opt.id+'" data-type="'+g.type+'" onclick="toggleOpt(this,'+g.id+','+opt.id+',\''+g.type+'\')">'+esc(opt.name)+'<span class="ts-opt-price">'+esc(extra)+'</span></span>';
                    if (opt.is_default){
                        if(!selectedOpts[g.id]) selectedOpts[g.id]=[];
                        if(selectedOpts[g.id].indexOf(opt.id)===-1) selectedOpts[g.id].push(opt.id);
                    }
                });
                html += '</div></div>';
            });
            area.innerHTML = html;
        })
        .catch(function(){});
}

window.toggleOpt = function(el, gid, oid, type) {
    if (type==='radio') {
        document.querySelectorAll('.ts-opt[data-gid="'+gid+'"]').forEach(function(o){ o.classList.remove('checked'); });
        el.classList.add('checked');
        selectedOpts[gid]=[oid];
    } else {
        el.classList.toggle('checked');
        if (!selectedOpts[gid]) selectedOpts[gid]=[];
        var idx2=selectedOpts[gid].indexOf(oid);
        if (idx2===-1) selectedOpts[gid].push(oid); else selectedOpts[gid].splice(idx2,1);
    }
};

window.addToCart = function(idx) {
    if (!LOGGED){ window.location.href='/admin/login.php'; return; }
    var item   = ITEMS[idx];
    var addBtn = document.getElementById('tsAddBtn');
    var fb     = document.getElementById('tsAddFb');
    if (!addBtn) return;
    var opts=[];
    Object.values(selectedOpts).forEach(function(arr){ arr.forEach(function(id){ opts.push(id); }); });
    var body = new URLSearchParams();
    body.append('action','add');
    body.append('menu_item_id',item.id);
    body.append('csrf_token',CSRF);
    body.append('quantity',qty);
    opts.forEach(function(id){ body.append('customization_options[]',id); });
    addBtn.classList.add('loading');
    addBtn.textContent='Adding…';
    fetch('/user/cart_update.php',{
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest'},
        body:body.toString()
    })
    .then(function(r){ return r.json(); })
    .then(function(data){
        addBtn.classList.remove('loading');
        if (data.error==='login_required'){ window.location.href='/admin/login.php'; return; }
        var badge=document.getElementById('navCartBadge');
        if (badge && data.cart_count!==undefined) badge.textContent=data.cart_count;
        addBtn.innerHTML='✓ Added!';
        if (fb) fb.classList.add('show');
        setTimeout(function(){
            addBtn.innerHTML='<svg viewBox="0 0 24 24"><path d="M11 9h2V6h3V4h-3V1h-2v3H8v2h3v3zm-4 9c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2zM7.17 14.75L7.2 15H19v-2H8.52L7 5H2V7h3.4l2.17 7.75z"/></svg>Add to Cart';
            if(fb) fb.classList.remove('show');
        },2200);
    })
    .catch(function(){ addBtn.classList.remove('loading'); addBtn.textContent='Error — try again'; });
};

function esc(str){
    var d=document.createElement('div');
    d.appendChild(document.createTextNode(String(str||'')));
    return d.innerHTML;
}

// ── Responsive resize ─────────────────────────────────────────
var resizeTimer;
window.addEventListener('resize', function(){
    clearTimeout(resizeTimer);
    resizeTimer=setTimeout(function(){
        calcLayout(); applySize(); buildItems();
    },150);
});

// ── Init ─────────────────────────────────────────────────────
applySize();
buildItems();
applyRotation(0);
// Mark first item active immediately
document.querySelectorAll('.ts-item')[0] && document.querySelectorAll('.ts-item')[0].classList.add('active');

})();
</script>
<?php endif; ?>

</body>
</html>
