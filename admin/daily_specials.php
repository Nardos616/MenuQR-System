<?php
// ============================================================
// MenuQR - Admin: Daily Specials Management
// Add, edit, pause, and remove everyday specials by date.
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/daily_specials.php';

requireLogin();
ensureDailySpecialsTable($pdo);

$today        = date('Y-m-d');
$tomorrow     = date('Y-m-d', strtotime('+1 day'));
$selectedDate = normalizeSpecialDate($_GET['date'] ?? $today);
$flashMsg     = '';
$flashType    = '';

// ── Handle POST actions ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted = $_POST['csrf_token'] ?? '';
    $stored    = $_SESSION['csrf_token'] ?? '';
    $action    = $_POST['action'] ?? '';
    $postDate  = normalizeSpecialDate($_POST['special_date'] ?? $selectedDate);

    if (!$submitted || !hash_equals($stored, $submitted)) {
        $flashMsg  = 'Invalid session token. Please refresh and try again.';
        $flashType = 'error';
    } else {
        if ($action === 'add' || $action === 'update') {
            $menuItemId   = (int)($_POST['menu_item_id'] ?? 0);
            $badgeLabel   = trim((string)($_POST['badge_label'] ?? ''));
            $note         = trim((string)($_POST['note'] ?? ''));
            $rawPrice     = trim((string)($_POST['special_price'] ?? ''));
            $specialPrice = null;

            if ($badgeLabel === '') {
                $badgeLabel = "Today's Special";
            }
            if (mb_strlen($badgeLabel) > 40) {
                $badgeLabel = mb_substr($badgeLabel, 0, 40);
            }
            if (mb_strlen($note) > 255) {
                $note = mb_substr($note, 0, 255);
            }
            $noteVal = $note !== '' ? $note : null;

            if ($rawPrice !== '') {
                if (!is_numeric($rawPrice) || (float)$rawPrice < 0) {
                    $flashMsg  = 'Special price must be a valid non-negative number.';
                    $flashType = 'error';
                } else {
                    $specialPrice = round((float)$rawPrice, 2);
                }
            }

            if ($flashType !== 'error') {
                if ($action === 'add') {
                    // Verify item exists
                    $chk = $pdo->prepare("SELECT id, food_name FROM menu_items WHERE id = ? LIMIT 1");
                    $chk->execute([$menuItemId]);
                    $foundItem = $chk->fetch();

                    if (!$foundItem) {
                        $flashMsg  = 'Please choose a valid menu item.';
                        $flashType = 'error';
                    } else {
                        $ins = $pdo->prepare(
                            "INSERT INTO daily_specials (menu_item_id, special_date, special_price, badge_label, note, is_active)
                             VALUES (?, ?, ?, ?, ?, 1)
                             ON DUPLICATE KEY UPDATE
                                 special_price = VALUES(special_price),
                                 badge_label   = VALUES(badge_label),
                                 note          = VALUES(note),
                                 is_active     = 1"
                        );
                        $ins->execute([$menuItemId, $postDate, $specialPrice, $badgeLabel, $noteVal]);
                        header('Location: /admin/daily_specials.php?date=' . urlencode($postDate) . '&msg=saved');
                        exit;
                    }
                } else {
                    $specialId = (int)($_POST['special_id'] ?? 0);
                    $upd = $pdo->prepare(
                        "UPDATE daily_specials
                         SET special_price = ?, badge_label = ?, note = ?
                         WHERE id = ?"
                    );
                    $upd->execute([$specialPrice, $badgeLabel, $noteVal, $specialId]);
                    header('Location: /admin/daily_specials.php?date=' . urlencode($postDate) . '&msg=updated');
                    exit;
                }
            }
        } elseif ($action === 'toggle') {
            $specialId = (int)($_POST['special_id'] ?? 0);
            $upd = $pdo->prepare(
                "UPDATE daily_specials SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?"
            );
            $upd->execute([$specialId]);
            header('Location: /admin/daily_specials.php?date=' . urlencode($postDate) . '&msg=toggled');
            exit;
        } elseif ($action === 'delete') {
            $specialId = (int)($_POST['special_id'] ?? 0);
            $del = $pdo->prepare("DELETE FROM daily_specials WHERE id = ?");
            $del->execute([$specialId]);
            header('Location: /admin/daily_specials.php?date=' . urlencode($postDate) . '&msg=deleted');
            exit;
        }
    }
    $selectedDate = $postDate;
}

if (!empty($_GET['msg'])) {
    $flashMsg = match ($_GET['msg']) {
        'saved'   => 'Daily special added for ' . date('M j, Y', strtotime($selectedDate)) . '.',
        'updated' => 'Daily special updated.',
        'toggled' => 'Daily special visibility updated.',
        'deleted' => 'Daily special removed.',
        default   => '',
    };
    $flashType = $flashMsg ? 'success' : '';
}

// ── Fetch data for selected date & planning overview ─────────
$specials    = getSpecialsForDate($pdo, $selectedDate, false);
$dateSummary = getSpecialsDateSummary($pdo, 12);

$itemsStmt = $pdo->query(
    "SELECT m.id, m.food_name, m.price, m.availability, c.category_name
     FROM menu_items m
     JOIN categories c ON c.id = m.category_id
     ORDER BY m.availability DESC, c.category_name ASC, m.food_name ASC"
);
$allMenuItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

$activeCount = 0;
foreach ($specials as $sp) {
    if ((int)$sp['is_active'] === 1) {
        $activeCount++;
    }
}

$activePage  = 'daily_specials';
$topbarTitle = 'Daily Specials';
$csrf        = csrfToken();
$badgePresets = ["Today's Special", "Chef's Pick", 'Limited Time', 'Happy Hour', 'Combo Deal'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Specials – MenuQR Admin</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <style>
        .ds-date-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
        }
        .ds-date-pills {
            display: flex;
            align-items: center;
            gap: .5rem;
            flex-wrap: wrap;
        }
        .ds-pill {
            display: inline-flex;
            align-items: center;
            padding: .45rem .95rem;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: #f8fafc;
            color: var(--text-secondary);
            font-size: .84rem;
            font-weight: 600;
            text-decoration: none;
            transition: background .15s, border-color .15s, color .15s;
        }
        .ds-pill:hover { border-color: var(--brand-accent); color: var(--brand-accent); }
        .ds-pill.active {
            background: var(--brand-accent);
            border-color: var(--brand-accent);
            color: #ffffff;
        }
        .ds-date-form {
            display: flex;
            align-items: center;
            gap: .5rem;
        }
        .ds-date-form input[type="date"] {
            height: 38px;
            padding: 0 .75rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-family: inherit;
            font-size: .86rem;
            color: var(--text-primary);
            background: #ffffff;
        }
        .ds-grid {
            display: grid;
            grid-template-columns: minmax(300px, 380px) 1fr;
            gap: 1.5rem;
            align-items: start;
        }
        .ds-presets {
            display: flex;
            flex-wrap: wrap;
            gap: .4rem;
            margin-top: .45rem;
        }
        .ds-preset-btn {
            padding: .25rem .65rem;
            border-radius: 999px;
            border: 1px solid var(--border);
            background: #f8fafc;
            color: var(--text-secondary);
            font-size: .74rem;
            font-weight: 600;
            cursor: pointer;
            transition: border-color .15s, color .15s, background .15s;
        }
        .ds-preset-btn:hover {
            border-color: var(--brand-accent);
            color: var(--brand-accent);
            background: #fff1f2;
        }
        .ds-discount-preview {
            font-size: .78rem;
            font-weight: 600;
            color: #15803d;
            margin-top: .35rem;
            min-height: 1.1em;
        }
        .ds-special-list {
            display: flex;
            flex-direction: column;
            gap: .9rem;
            padding: 1.25rem;
        }
        .ds-item {
            display: grid;
            grid-template-columns: 72px 1fr auto;
            gap: 1rem;
            align-items: center;
            padding: .9rem;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: #ffffff;
            transition: border-color .15s, box-shadow .15s;
        }
        .ds-item:hover {
            border-color: #cbd5e1;
            box-shadow: var(--shadow-sm);
        }
        .ds-item.is-paused { opacity: .68; background: #f8fafc; }
        .ds-thumb {
            width: 72px;
            height: 72px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid var(--border);
            background: #f1f5f9;
        }
        .ds-thumb-ph {
            width: 72px;
            height: 72px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            font-size: 1.4rem;
        }
        .ds-item-meta {
            display: flex;
            align-items: center;
            gap: .5rem;
            flex-wrap: wrap;
            margin-bottom: .25rem;
        }
        .ds-badge {
            display: inline-flex;
            align-items: center;
            padding: .18rem .58rem;
            border-radius: 999px;
            background: #fff8e7;
            border: 1px solid #fde68a;
            color: #b45309;
            font-size: .7rem;
            font-weight: 700;
        }
        .ds-name {
            font-size: .98rem;
            font-weight: 700;
            color: var(--text-primary);
        }
        .ds-cat {
            font-size: .75rem;
            color: var(--text-muted);
        }
        .ds-price-row {
            display: flex;
            align-items: baseline;
            gap: .5rem;
            margin-top: .25rem;
            font-size: .88rem;
        }
        .ds-price-now { font-weight: 800; color: var(--text-primary); }
        .ds-price-old { color: var(--text-muted); text-decoration: line-through; font-size: .8rem; }
        .ds-discount-tag {
            font-size: .7rem;
            font-weight: 700;
            color: #15803d;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            padding: .08rem .4rem;
            border-radius: 999px;
        }
        .ds-note {
            font-size: .8rem;
            color: var(--text-secondary);
            margin-top: .3rem;
        }
        .ds-actions {
            display: flex;
            align-items: center;
            gap: .45rem;
            flex-wrap: wrap;
            justify-content: flex-end;
        }
        .ds-summary-grid {
            display: flex;
            flex-wrap: wrap;
            gap: .65rem;
            padding: 1.15rem 1.25rem;
        }
        .ds-day-chip {
            display: inline-flex;
            align-items: center;
            gap: .55rem;
            padding: .5rem .9rem;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: #ffffff;
            color: var(--text-primary);
            font-size: .82rem;
            font-weight: 600;
            text-decoration: none;
            transition: border-color .15s, background .15s;
        }
        .ds-day-chip:hover { border-color: var(--brand-accent); background: #fff1f2; }
        .ds-day-chip.active { border-color: var(--brand-accent); background: #fff1f2; color: var(--brand-accent); }
        .ds-day-count {
            font-size: .72rem;
            font-weight: 700;
            padding: .1rem .45rem;
            border-radius: 999px;
            background: #f1f5f9;
            color: var(--text-secondary);
        }
        @media (max-width: 980px) {
            .ds-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 600px) {
            .ds-item { grid-template-columns: 56px 1fr; }
            .ds-thumb, .ds-thumb-ph { width: 56px; height: 56px; }
            .ds-actions { grid-column: 1 / -1; justify-content: flex-start; }
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content">

    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="page-body">

        <div class="page-heading">
            <h1>Daily Specials</h1>
            <p>Schedule and manage everyday featured dishes and special prices shown to customers.</p>
        </div>

        <?php if ($flashMsg !== ''): ?>
            <div class="flash <?= $flashType === 'success' ? 'flash-success' : 'flash-error' ?>">
                <?= e($flashMsg) ?>
            </div>
        <?php endif; ?>

        <!-- Date selector bar -->
        <div class="ds-date-bar">
            <div class="ds-date-pills">
                <a href="/admin/daily_specials.php?date=<?= e($today) ?>"
                   class="ds-pill <?= $selectedDate === $today ? 'active' : '' ?>">Today</a>
                <a href="/admin/daily_specials.php?date=<?= e($tomorrow) ?>"
                   class="ds-pill <?= $selectedDate === $tomorrow ? 'active' : '' ?>">Tomorrow</a>
                <span style="font-size:.86rem;color:var(--text-secondary);margin-left:.35rem;">
                    Showing: <strong><?= e(date('l, M j, Y', strtotime($selectedDate))) ?></strong>
                    (<?= $activeCount ?> active)
                </span>
            </div>
            <form method="GET" action="/admin/daily_specials.php" class="ds-date-form">
                <input type="date" name="date" value="<?= e($selectedDate) ?>" aria-label="Choose date">
                <button type="submit" class="btn btn-secondary">Go</button>
            </form>
        </div>

        <div class="ds-grid">

            <!-- Add / Schedule Special Form -->
            <div class="form-card">
                <div class="form-card-header">
                    <h2>Add Daily Special</h2>
                </div>
                <form method="POST" action="/admin/daily_specials.php?date=<?= urlencode($selectedDate) ?>" style="padding:1.25rem;">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="add">

                    <div class="field">
                        <label for="dsItemSelect">Menu Item *</label>
                        <select id="dsItemSelect" name="menu_item_id" required>
                            <option value="">— Select a dish or drink —</option>
                            <?php foreach ($allMenuItems as $mi): ?>
                                <option value="<?= (int)$mi['id'] ?>" data-price="<?= htmlspecialchars((string)$mi['price'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= e($mi['food_name']) ?> (<?= e($mi['category_name']) ?> — Birr <?= number_format((float)$mi['price'], 2) ?>)<?= $mi['availability'] ? '' : ' [Unavailable]' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="dsDateInput">Date *</label>
                        <input type="date" id="dsDateInput" name="special_date" value="<?= e($selectedDate) ?>" required>
                    </div>

                    <div class="field">
                        <label for="dsPriceInput">Special Price (Birr, optional)</label>
                        <input type="number" id="dsPriceInput" name="special_price" step="0.01" min="0"
                               placeholder="Leave blank to keep regular price">
                        <div class="ds-discount-preview" id="dsDiscountPreview"></div>
                    </div>

                    <div class="field">
                        <label for="dsBadgeInput">Badge Label</label>
                        <input type="text" id="dsBadgeInput" name="badge_label" maxlength="40"
                               value="Today's Special" placeholder="e.g. Chef's Pick">
                        <div class="ds-presets">
                            <?php foreach ($badgePresets as $preset): ?>
                                <button type="button" class="ds-preset-btn"
                                        data-preset="<?= htmlspecialchars($preset, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= e($preset) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="field">
                        <label for="dsNoteInput">Short Note (optional)</label>
                        <textarea id="dsNoteInput" name="note" rows="2" maxlength="255"
                                  placeholder="e.g. Served with fresh house salad while supplies last."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width:100%;">Save Daily Special</button>
                </form>
            </div>

            <!-- Scheduled Specials for Selected Date -->
            <div class="content-card">
                <div class="content-card-header">
                    <h2>Specials for <?= e(date('M j, Y', strtotime($selectedDate))) ?></h2>
                    <span class="card-badge"><?= count($specials) ?> scheduled</span>
                </div>

                <?php if (empty($specials)): ?>
                    <div class="empty-state" style="padding:3rem 1.5rem;">
                        <h3>No specials scheduled for this date</h3>
                        <p>Use the form on the left to add dishes for <?= e(date('M j, Y', strtotime($selectedDate))) ?>.</p>
                    </div>
                <?php else: ?>
                    <div class="ds-special-list">
                        <?php foreach ($specials as $sp):
                            $imgFile   = $sp['image'] ?? '';
                            $hasImg    = $imgFile !== '' && file_exists(__DIR__ . '/../uploads/menu/' . $imgFile);
                            $regPrice  = (float)$sp['regular_price'];
                            $specPrice = $sp['special_price'] !== null ? (float)$sp['special_price'] : null;
                            $hasDisc   = $specPrice !== null && $specPrice < $regPrice && $regPrice > 0;
                            $discPct   = $hasDisc ? (int)round((($regPrice - $specPrice) / $regPrice) * 100) : 0;
                        ?>
                            <div class="ds-item <?= (int)$sp['is_active'] === 1 ? '' : 'is-paused' ?>">
                                <?php if ($hasImg): ?>
                                    <img class="ds-thumb" src="/uploads/menu/<?= rawurlencode($imgFile) ?>" alt="<?= e($sp['food_name']) ?>">
                                <?php else: ?>
                                    <div class="ds-thumb-ph" aria-hidden="true">🍽</div>
                                <?php endif; ?>

                                <div>
                                    <div class="ds-item-meta">
                                        <span class="ds-badge"><?= e($sp['badge_label']) ?></span>
                                        <span class="badge <?= (int)$sp['is_active'] === 1 ? 'badge-available' : 'badge-unavailable' ?>">
                                            <?= (int)$sp['is_active'] === 1 ? 'Active' : 'Paused' ?>
                                        </span>
                                        <?php if (!(int)$sp['availability']): ?>
                                            <span class="badge badge-unavailable">Item Hidden</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="ds-name"><?= e($sp['food_name']) ?></div>
                                    <div class="ds-cat"><?= e($sp['category_name']) ?></div>
                                    <div class="ds-price-row">
                                        <?php if ($specPrice !== null): ?>
                                            <span class="ds-price-now">Birr <?= number_format($specPrice, 2) ?></span>
                                            <?php if ($specPrice != $regPrice): ?>
                                                <span class="ds-price-old">Birr <?= number_format($regPrice, 2) ?></span>
                                            <?php endif; ?>
                                            <?php if ($discPct > 0): ?>
                                                <span class="ds-discount-tag">-<?= $discPct ?>%</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="ds-price-now">Birr <?= number_format($regPrice, 2) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($sp['note'])): ?>
                                        <div class="ds-note"><?= e($sp['note']) ?></div>
                                    <?php endif; ?>
                                </div>

                                <div class="ds-actions">
                                    <form method="POST" action="/admin/daily_specials.php?date=<?= urlencode($selectedDate) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="special_id" value="<?= (int)$sp['id'] ?>">
                                        <input type="hidden" name="special_date" value="<?= e($selectedDate) ?>">
                                        <button type="submit" class="btn <?= (int)$sp['is_active'] === 1 ? 'btn-toggle-off' : 'btn-toggle-on' ?>">
                                            <?= (int)$sp['is_active'] === 1 ? 'Pause' : 'Activate' ?>
                                        </button>
                                    </form>
                                    <form method="POST" action="/admin/daily_specials.php?date=<?= urlencode($selectedDate) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="special_id" value="<?= (int)$sp['id'] ?>">
                                        <input type="hidden" name="special_date" value="<?= e($selectedDate) ?>">
                                        <button type="submit" class="btn btn-danger">Remove</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>

        <!-- Schedule Overview across dates -->
        <?php if (!empty($dateSummary)): ?>
            <div class="content-card" style="margin-top:1.5rem;">
                <div class="content-card-header">
                    <h2>Scheduled Dates Overview</h2>
                    <span class="card-badge"><?= count($dateSummary) ?> dates</span>
                </div>
                <div class="ds-summary-grid">
                    <?php foreach ($dateSummary as $row):
                        $d = $row['special_date'];
                        $label = ($d === $today) ? 'Today (' . date('M j', strtotime($d)) . ')'
                            : (($d === $tomorrow) ? 'Tomorrow (' . date('M j', strtotime($d)) . ')'
                            : date('D, M j, Y', strtotime($d)));
                    ?>
                        <a href="/admin/daily_specials.php?date=<?= urlencode($d) ?>"
                           class="ds-day-chip <?= $d === $selectedDate ? 'active' : '' ?>">
                            <?= e($label) ?>
                            <span class="ds-day-count"><?= (int)$row['active_count'] ?>/<?= (int)$row['total_count'] ?> active</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </main>
</div>

<script>
(function () {
    const itemSel = document.getElementById('dsItemSelect');
    const priceIn = document.getElementById('dsPriceInput');
    const badgeIn = document.getElementById('dsBadgeInput');
    const preview = document.getElementById('dsDiscountPreview');

    function updateDiscount() {
        if (!itemSel || !priceIn || !preview) return;
        const opt = itemSel.options[itemSel.selectedIndex];
        const reg = opt ? parseFloat(opt.getAttribute('data-price') || '0') : 0;
        const sp  = parseFloat(priceIn.value);
        if (!reg || isNaN(sp) || priceIn.value.trim() === '') {
            preview.textContent = '';
            return;
        }
        if (sp < reg) {
            const pct = Math.round(((reg - sp) / reg) * 100);
            preview.style.color = '#15803d';
            preview.textContent = pct + '% off regular price (Birr ' + reg.toFixed(2) + ')';
        } else if (sp > reg) {
            preview.style.color = '#b45309';
            preview.textContent = 'Higher than regular price (Birr ' + reg.toFixed(2) + ')';
        } else {
            preview.style.color = '#64748b';
            preview.textContent = 'Same as regular price.';
        }
    }

    if (itemSel) itemSel.addEventListener('change', updateDiscount);
    if (priceIn) priceIn.addEventListener('input', updateDiscount);

    document.querySelectorAll('.ds-preset-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (badgeIn) badgeIn.value = btn.getAttribute('data-preset') || '';
        });
    });
})();
</script>

<?php require_once __DIR__ . '/includes/sidebar_js.php'; ?>
</body>
</html>
