<?php
// ============================================================
// MenuQR - Customer-Facing Digital Menu
// Public page — no login required to browse.
// ============================================================

if (!defined('MENUQR_AUTH_LOADED')) {
    require_once __DIR__ . '/config/auth.php';
    define('MENUQR_AUTH_LOADED', true);
}
if (!defined('MENUQR_DB_LOADED')) {
    require_once __DIR__ . '/config/database.php';
    define('MENUQR_DB_LOADED', true);
}

$loggedIn = !empty($_SESSION['user_id']);

// Server-side pre-filter
$search   = trim($_GET['search']   ?? '');
$catFilter = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// Fetch categories
$catStmt = $pdo->query(
    "SELECT c.id, c.category_name, COUNT(m.id) AS item_count
     FROM categories c
     INNER JOIN menu_items m ON m.category_id = c.id AND m.availability = 1
     GROUP BY c.id
     ORDER BY c.category_name ASC"
);
$categories = $catStmt->fetchAll();

// Fetch items (server-side filter if present)
$sql = "SELECT m.id, m.food_name, m.description, m.price, m.image,
               m.availability, m.category_id, c.category_name
        FROM menu_items m
        JOIN categories c ON c.id = m.category_id
        WHERE m.availability = 1";
$params = [];
if ($search !== '') {
    $sql    .= " AND (m.food_name LIKE ? OR m.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($catFilter > 0) {
    $sql    .= " AND m.category_id = ?";
    $params[] = $catFilter;
}
$sql .= " ORDER BY c.category_name ASC, m.food_name ASC";

$itemStmt = $pdo->prepare($sql);
$itemStmt->execute($params);
$items = $itemStmt->fetchAll();

// Favorites for logged-in user
$userFavs = [];
if ($loggedIn) {
    $favStmt = $pdo->prepare("SELECT menu_item_id FROM favorites WHERE user_id = ?");
    $favStmt->execute([(int)$_SESSION['user_id']]);
    $userFavs = array_column($favStmt->fetchAll(), 'menu_item_id');
}

$totalItems = count($items);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Menu – MenuQR</title>
    <meta name="description" content="Browse our full menu. Filter by category or search for your favourite dish.">
</head>
<body>

<?php require_once __DIR__ . '/customer/includes/header.php'; ?>

<!-- Page header -->
<div class="page-header">
    <h1>Our Menu</h1>
    <p>Fresh ingredients, great flavours. Browse, search, and enjoy.</p>
</div>

<!-- Filter bar -->
<div class="filter-bar">
    <div class="filter-search-wrap">
        <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0016 9.5 6.5 6.5 0 109.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
        <input class="filter-search" type="text" id="searchInput"
               placeholder="Search for a dish or drink…"
               autocomplete="off" aria-label="Search menu"
               value="<?= e($search) ?>">
    </div>

    <div class="cat-tabs" id="catTabs" role="tablist">
        <button class="cat-tab <?= $catFilter === 0 ? 'active' : '' ?>"
                data-cat="all" role="tab"
                aria-selected="<?= $catFilter === 0 ? 'true' : 'false' ?>">
            All Items
            <span class="tab-count"><?= $totalItems ?></span>
        </button>
        <?php foreach ($categories as $cat): ?>
        <button class="cat-tab <?= $catFilter === (int)$cat['id'] ? 'active' : '' ?>"
                data-cat="<?= (int)$cat['id'] ?>" role="tab"
                aria-selected="<?= $catFilter === (int)$cat['id'] ? 'true' : 'false' ?>">
            <?= e($cat['category_name']) ?>
            <span class="tab-count"><?= (int)$cat['item_count'] ?></span>
        </button>
        <?php endforeach; ?>
    </div>
</div>

<!-- Main content -->
<main class="section" style="padding-top:1.5rem;">
    <p class="results-meta" id="resultsMeta" aria-live="polite"></p>

    <div class="cards-grid" id="cardsGrid">
        <?php if (empty($items)): ?>
        <div style="grid-column:1/-1; text-align:center; padding:4rem 1rem; color:var(--text-muted);">
            <p style="font-size:3rem; margin-bottom:1rem;">🍽️</p>
            <h3 style="font-size:1.1rem; font-weight:700; margin-bottom:.4rem; color:var(--text-sec);">
                <?= $search ? 'No results for "' . e($search) . '"' : 'Menu coming soon' ?>
            </h3>
            <p style="font-size:.875rem;">
                <?= $search ? 'Try a different search term or browse by category.' : "We're still adding items. Check back shortly!" ?>
            </p>
        </div>
        <?php else: ?>

        <?php foreach ($items as $item): ?>
        <?php
        $imgFile = $item['image'];
        $hasImg  = $imgFile && file_exists(__DIR__ . '/uploads/menu/' . $imgFile);
        $isFav   = in_array($item['id'], $userFavs);
        ?>
        <div class="food-card"
             data-cat="<?= (int)$item['category_id'] ?>"
             data-name="<?= e(mb_strtolower($item['food_name'])) ?>"
             data-desc="<?= e(mb_strtolower($item['description'] ?? '')) ?>">

            <div class="food-card-img-wrap" style="cursor:pointer;"
                 onclick="openModal(<?= (int)$item['id'] ?>)">
                <?php if ($hasImg): ?>
                    <img class="food-card-img"
                         src="/uploads/menu/<?= e($imgFile) ?>"
                         alt="<?= e($item['food_name']) ?>" loading="lazy">
                <?php else: ?>
                    <div class="food-card-placeholder">
                        <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                    </div>
                <?php endif; ?>
                <span class="food-card-cat"><?= e($item['category_name']) ?></span>

                <!-- Favorite button -->
                <button type="button"
                        class="fav-btn <?= $isFav ? 'active' : '' ?>"
                        data-id="<?= (int)$item['id'] ?>"
                        onclick="event.stopPropagation(); toggleFav(this, <?= (int)$item['id'] ?>)"
                        title="<?= $isFav ? 'Remove from favorites' : 'Add to favorites' ?>">
                    <svg viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                </button>
            </div>

            <div class="food-card-body" style="cursor:pointer;" onclick="openModal(<?= (int)$item['id'] ?>)">
                <div class="food-card-name"><?= e($item['food_name']) ?></div>
                <div class="food-card-desc">
                    <?= $item['description'] ? e($item['description']) : '<em style="color:var(--text-muted)">No description available.</em>' ?>
                </div>
            </div>

            <div class="food-card-footer">
                <span class="food-price">Birr <?= number_format((float)$item['price'], 2) ?></span>
                <button type="button" class="btn-add-cart"
                        onclick="addToCart(<?= (int)$item['id'] ?>)">
                    <svg viewBox="0 0 24 24"><path d="M11 9h2V6h3V4h-3V1h-2v3H8v2h3v3zm-4 9c-1.1 0-1.99.9-1.99 2S5.9 22 7 22s2-.9 2-2-.9-2-2-2zm10 0c-1.1 0-1.99.9-1.99 2S15.9 22 17 22s2-.9 2-2-.9-2-2-2zM7.17 14.75L7.2 15H19v-2H8.52L7 5H2V7h3.4l2.17 7.75z"/></svg>
                    Add to Cart
                </button>
            </div>
        </div>
        <?php endforeach; ?>

        <?php endif; ?>
    </div>

    <div class="empty-state" id="emptyState">
        <div class="empty-state-icon">🔍</div>
        <h3 id="emptyTitle">No items found</h3>
        <p id="emptyMsg">Try a different search term or category.</p>
    </div>
</main>

<!-- Food detail modal -->
<div class="modal-backdrop" id="detailModal" onclick="if(event.target===this)closeModal()">
    <div class="modal" id="detailModalInner">
        <button class="modal-close" onclick="closeModal()">✕</button>
        <div id="modalContent"></div>
    </div>
</div>

<!-- Items data for JS -->
<script>
var ITEMS_DATA = <?= json_encode(array_map(function($it) use ($userFavs) {
    return [
        'id'       => (int)$it['id'],
        'name'     => $it['food_name'],
        'desc'     => $it['description'] ?? '',
        'price'    => number_format((float)$it['price'], 2),
        'cat'      => $it['category_name'],
        'img'      => $it['image'] ?? '',
        'isFav'    => in_array($it['id'], $userFavs),
    ];
}, $items)) ?>;

var LOGGED_IN = <?= $loggedIn ? 'true' : 'false' ?>;
var CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;

(function() {
    'use strict';

    var searchInput = document.getElementById('searchInput');
    var catTabs     = document.querySelectorAll('.cat-tab');
    var cards       = document.querySelectorAll('.food-card');
    var emptyState  = document.getElementById('emptyState');
    var emptyTitle  = document.getElementById('emptyTitle');
    var emptyMsg    = document.getElementById('emptyMsg');
    var resultsMeta = document.getElementById('resultsMeta');

    var activeCat  = 'all';
    var searchTerm = searchInput.value.trim().toLowerCase();

    function applyFilters() {
        var visible = 0;
        cards.forEach(function(card) {
            var catOk  = activeCat === 'all' || card.dataset.cat === activeCat;
            var termOk = searchTerm === '' ||
                         card.dataset.name.includes(searchTerm) ||
                         card.dataset.desc.includes(searchTerm);
            var show   = catOk && termOk;
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        if (visible === 0) {
            resultsMeta.textContent = '';
            emptyState.classList.add('visible');
            if (searchTerm !== '') {
                emptyTitle.textContent = 'No results for "' + searchTerm + '"';
                emptyMsg.textContent   = 'Try a different word, or browse by category.';
            } else {
                emptyTitle.textContent = 'No items in this category yet.';
                emptyMsg.textContent   = 'Select another category or view all items.';
            }
        } else {
            emptyState.classList.remove('visible');
            resultsMeta.innerHTML = 'Showing <strong>' + visible + '</strong> item' +
                (visible !== 1 ? 's' : '') +
                (activeCat !== 'all' || searchTerm !== '' ? ' matching your selection' : '');
        }
    }

    catTabs.forEach(function(tab) {
        tab.addEventListener('click', function() {
            catTabs.forEach(function(t) {
                t.classList.remove('active');
                t.setAttribute('aria-selected', 'false');
            });
            this.classList.add('active');
            this.setAttribute('aria-selected', 'true');
            activeCat = this.dataset.cat;
            applyFilters();
        });
    });

    searchInput.addEventListener('input', function() {
        searchTerm = this.value.trim().toLowerCase();
        applyFilters();
    });

    applyFilters();
})();

// --- Detail modal ---
function openModal(id) {
    var item = ITEMS_DATA.find(function(i) { return i.id === id; });
    if (!item) return;

    var imgHtml = item.img
        ? '<div class="modal-img-wrap"><img class="modal-img" src="/uploads/menu/' + escHtml(item.img) + '" alt="' + escHtml(item.name) + '"></div>'
        : '<div class="modal-placeholder"><svg viewBox="0 0 24 24" style="width:64px;height:64px;fill:#94a3b8;opacity:.35"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg></div>';

    document.getElementById('modalContent').innerHTML =
        imgHtml +
        '<div class="modal-body">' +
            '<div class="modal-cat">' + escHtml(item.cat) + '</div>' +
            '<div class="modal-title">' + escHtml(item.name) + '</div>' +
            '<div class="modal-desc">' + escHtml(item.desc || 'No description available.') + '</div>' +
            '<div class="modal-price">Birr ' + item.price + '</div>' +
            '<div class="modal-footer">' +
                '<button type="button" class="btn btn-primary" onclick="addToCart(' + id + '); closeModal();">' +
                    'Add to Cart' +
                '</button>' +
                '<button type="button" class="btn btn-secondary" onclick="closeModal()">Close</button>' +
            '</div>' +
        '</div>';

    document.getElementById('detailModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('detailModal').classList.remove('active');
    document.body.style.overflow = '';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});

// --- Add to cart ---
function addToCart(id) {
    if (!LOGGED_IN) {
        window.location.href = '/admin/login.php';
        return;
    }
    fetch('/user/cart_update.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: 'action=add&menu_item_id=' + id + '&csrf_token=' + encodeURIComponent(CSRF_TOKEN)
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.cart_count !== undefined) {
            var badge = document.getElementById('navCartBadge');
            if (badge) badge.textContent = data.cart_count;
        }
    })
    .catch(function() {});
}

// --- Toggle favorite ---
function toggleFav(btn, id) {
    if (!LOGGED_IN) {
        window.location.href = '/admin/login.php';
        return;
    }
    fetch('/user/favorites_toggle.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: 'menu_item_id=' + id + '&csrf_token=' + encodeURIComponent(CSRF_TOKEN)
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.error === 'login_required') {
            window.location.href = '/admin/login.php';
            return;
        }
        if (data.status === 'added') {
            btn.classList.add('active');
        } else if (data.status === 'removed') {
            btn.classList.remove('active');
        }
    })
    .catch(function() {});
}

function escHtml(str) {
    var d = document.createElement('div');
    d.appendChild(document.createTextNode(str));
    return d.innerHTML;
}
</script>

<?php require_once __DIR__ . '/customer/includes/footer.php'; ?>
</body>
</html>
