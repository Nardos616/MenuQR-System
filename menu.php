<?php

// ============================================================
// MenuQR - Customer-Facing Digital Menu
// Public page — no login required.
// ============================================================

require_once __DIR__ . '/config/database.php';

// --- Fetch all categories that have at least one available item ---
$catStmt = $pdo->query(
    "SELECT c.id, c.category_name, COUNT(m.id) AS item_count
     FROM categories c
     INNER JOIN menu_items m ON m.category_id = c.id AND m.availability = 1
     GROUP BY c.id
     ORDER BY c.category_name ASC"
);
$categories = $catStmt->fetchAll();

// --- Fetch all available menu items with their category name -----
$itemStmt = $pdo->query(
    "SELECT m.id, m.food_name, m.description, m.price, m.image,
            m.availability, m.category_id, c.category_name
     FROM menu_items m
     JOIN categories c ON c.id = m.category_id
     WHERE m.availability = 1
     ORDER BY c.category_name ASC, m.food_name ASC"
);
$items = $itemStmt->fetchAll();

$totalItems = count($items);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Menu – MenuQR</title>
    <meta name="description" content="Browse our full menu. Filter by category or search for your favourite dish.">
    <link rel="stylesheet" href="/assets/css/menu.css">
</head>
<body>

<!-- =========================================================
     HERO HEADER
     ========================================================= -->
<header class="hero">
    <div class="hero-logo">
        <svg viewBox="0 0 24 24">
            <path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zM13 3h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 13h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm8 0h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm-4 4h2v2h-2v-2zm2 0h2v2h-2v-2zm2 0h2v2h-2v-2z"/>
        </svg>
    </div>
    <h1>Our Menu</h1>
    <p class="hero-tagline">
        Fresh ingredients, great flavours.<br>
        Browse, search, and enjoy.
    </p>
</header>

<!-- =========================================================
     STICKY TOOLBAR  (search + category tabs)
     ========================================================= -->
<div class="toolbar">

    <!-- Search bar -->
    <div class="search-wrap">
        <svg viewBox="0 0 24 24">
            <path d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0016 9.5 6.5 6.5 0 109.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/>
        </svg>
        <input class="search-input"
               type="text"
               id="searchInput"
               placeholder="Search for a dish or drink…"
               autocomplete="off"
               aria-label="Search menu">
    </div>

    <!-- Category filter tabs -->
    <div class="cat-tabs" id="catTabs" role="tablist">

        <!-- "All" tab -->
        <button class="cat-tab active"
                data-cat="all"
                role="tab"
                aria-selected="true">
            All Items
            <span class="tab-count"><?= $totalItems ?></span>
        </button>

        <?php foreach ($categories as $cat): ?>
            <button class="cat-tab"
                    data-cat="<?= (int) $cat['id'] ?>"
                    role="tab"
                    aria-selected="false">
                <?= htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8') ?>
                <span class="tab-count"><?= (int) $cat['item_count'] ?></span>
            </button>
        <?php endforeach; ?>

    </div>
</div>

<!-- =========================================================
     MAIN CONTENT
     ========================================================= -->
<main class="main">

    <!-- Results count line (updated by JS) -->
    <p class="results-meta" id="resultsMeta" aria-live="polite"></p>

    <!-- Food card grid -->
    <div class="cards-grid" id="cardsGrid">

        <?php if (empty($items)): ?>
            <!-- No items in DB at all — rendered server-side -->
            <div style="grid-column:1/-1; text-align:center; padding:4rem 1rem; color:var(--text-muted);">
                <p style="font-size:3rem; margin-bottom:1rem;">🍽️</p>
                <h3 style="font-size:1.1rem; font-weight:700; margin-bottom:.4rem; color:var(--text-sec);">
                    Menu coming soon
                </h3>
                <p style="font-size:.875rem;">
                    We're still adding items. Check back shortly!
                </p>
            </div>
        <?php else: ?>

            <?php foreach ($items as $item): ?>
            <div class="food-card"
                 data-cat="<?= (int) $item['category_id'] ?>"
                 data-name="<?= htmlspecialchars(mb_strtolower($item['food_name']), ENT_QUOTES, 'UTF-8') ?>"
                 data-desc="<?= htmlspecialchars(mb_strtolower($item['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

                <!-- Image -->
                <div class="food-card-img-wrap">
                    <?php
                    $imgFile  = $item['image'];
                    $imgPath  = __DIR__ . '/uploads/menu/' . $imgFile;
                    $hasImage = $imgFile && file_exists($imgPath);
                    ?>

                    <?php if ($hasImage): ?>
                        <img class="food-card-img"
                             src="/uploads/menu/<?= htmlspecialchars($imgFile, ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($item['food_name'], ENT_QUOTES, 'UTF-8') ?>"
                             loading="lazy">
                    <?php else: ?>
                        <div class="food-card-placeholder">
                            <svg viewBox="0 0 24 24">
                                <path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/>
                            </svg>
                        </div>
                    <?php endif; ?>

                    <!-- Category label -->
                    <span class="food-card-cat">
                        <?= htmlspecialchars($item['category_name'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <!-- Body -->
                <div class="food-card-body">
                    <div class="food-card-name">
                        <?= htmlspecialchars($item['food_name'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <?php if ($item['description']): ?>
                        <div class="food-card-desc">
                            <?= htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php else: ?>
                        <div class="food-card-desc" style="font-style:italic;">
                            No description available.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Footer -->
                <div class="food-card-footer">
                    <span class="food-price">
                        $<?= number_format((float) $item['price'], 2) ?>
                    </span>
                    <span class="avail-badge badge-available">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="6"/></svg>
                        Available
                    </span>
                </div>

            </div>
            <?php endforeach; ?>

        <?php endif; ?>

    </div>
    <!-- /cards-grid -->

    <!-- Empty / no-results state (shown by JS) -->
    <div class="empty-state" id="emptyState">
        <div class="empty-state-icon">🔍</div>
        <h3 id="emptyTitle">No items found</h3>
        <p id="emptyMsg">Try a different search term or category.</p>
    </div>

</main>

<!-- =========================================================
     FOOTER
     ========================================================= -->
<footer class="site-footer">
    <p>Powered by <strong>MenuQR</strong> &nbsp;·&nbsp;
       <a href="/admin/login.php">Admin Login</a>
    </p>
</footer>

<!-- =========================================================
     JAVASCRIPT — client-side filter + search (no page reload)
     ========================================================= -->
<script>
(function () {
    'use strict';

    const searchInput  = document.getElementById('searchInput');
    const catTabs      = document.querySelectorAll('.cat-tab');
    const cards        = document.querySelectorAll('.food-card');
    const emptyState   = document.getElementById('emptyState');
    const emptyTitle   = document.getElementById('emptyTitle');
    const emptyMsg     = document.getElementById('emptyMsg');
    const resultsMeta  = document.getElementById('resultsMeta');

    let activeCat  = 'all';   // currently selected category id or 'all'
    let searchTerm = '';      // current search string (lowercase)

    // --- Apply both filters and update the UI ---------------
    function applyFilters() {
        let visible = 0;

        cards.forEach(function (card) {
            const catMatch  = activeCat === 'all' || card.dataset.cat === activeCat;
            const nameMatch = card.dataset.name.includes(searchTerm);
            const descMatch = card.dataset.desc.includes(searchTerm);
            const show      = catMatch && (searchTerm === '' || nameMatch || descMatch);

            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        // Update results line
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

    // --- Category tab click ---------------------------------
    catTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            catTabs.forEach(function (t) {
                t.classList.remove('active');
                t.setAttribute('aria-selected', 'false');
            });
            this.classList.add('active');
            this.setAttribute('aria-selected', 'true');
            activeCat = this.dataset.cat;
            applyFilters();
        });
    });

    // --- Search input ---------------------------------------
    searchInput.addEventListener('input', function () {
        searchTerm = this.value.trim().toLowerCase();
        applyFilters();
    });

    // Run once on load to set the initial results meta line
    applyFilters();

})();
</script>

</body>
</html>
