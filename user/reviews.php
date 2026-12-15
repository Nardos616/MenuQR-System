<?php
// ============================================================
// MenuQR - My Reviews
// Shows ONLY the logged-in customer's own reviews.
// No other customer's data is ever fetched or displayed.
// ============================================================

if (!defined('MENUQR_AUTH_LOADED')) {
    require_once __DIR__ . '/../config/auth.php';
    define('MENUQR_AUTH_LOADED', true);
}
if (!defined('MENUQR_DB_LOADED')) {
    require_once __DIR__ . '/../config/database.php';
    define('MENUQR_DB_LOADED', true);
}

if (empty($_SESSION['user_id'])) {
    header('Location: /admin/login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

// Flash message from redirect
$flashMsg  = '';
$flashType = 'flash-success';
if (!empty($_GET['msg'])) {
    $flashMsg = match($_GET['msg']) {
        'deleted' => 'Review deleted successfully.',
        'saved'   => 'Review saved successfully.',
        default   => ''
    };
}

// Fetch ONLY this user's reviews — privacy enforced at SQL level
$stmt = $pdo->prepare(
    "SELECT r.id, r.rating, r.comment, r.is_hidden, r.created_at, r.updated_at,
            m.id AS item_id, m.food_name, m.image, c.category_name
     FROM reviews r
     JOIN menu_items m ON m.id = r.menu_item_id
     JOIN categories c ON c.id = m.category_id
     WHERE r.user_id = ?
     ORDER BY r.updated_at DESC"
);
$stmt->execute([$userId]);
$myReviews = $stmt->fetchAll();

$csrfToken   = csrfToken();
$activePage  = '';           // no sidebar — customer page
$topbarTitle = 'My Reviews';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reviews – MenuQR</title>
</head>
<body>

<?php require_once __DIR__ . '/../customer/includes/header.php'; ?>

<div class="page-header">
    <h1>My Reviews</h1>
    <p>Your personal ratings and comments. Only you can see these.</p>
</div>

<div class="section">

    <div class="breadcrumb">
        <a href="/index.php">Home</a>
        <span class="breadcrumb-sep">›</span>
        <a href="/user/dashboard.php">Dashboard</a>
        <span class="breadcrumb-sep">›</span>
        <span>My Reviews</span>
    </div>

    <?php if ($flashMsg): ?>
        <div class="flash <?= $flashType ?>">
            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
            <?= e($flashMsg) ?>
        </div>
    <?php endif; ?>

    <!-- Privacy notice -->
    <div class="alert alert-info" style="margin-bottom:1.5rem;">
        <strong>Privacy:</strong> Your reviews and comments are private.
        Only you can see what you have written. Average ratings are calculated
        from all customers but no one else's comments are shown to you.
    </div>

    <?php if (empty($myReviews)): ?>
        <div style="text-align:center;padding:4rem 1.5rem;background:var(--white,#fff);border:1px solid var(--border,#e2e8f0);border-radius:12px;">
            <p style="font-size:3rem;margin-bottom:.75rem;">⭐</p>
            <h3 style="font-size:1.1rem;font-weight:700;color:var(--text-sec,#64748b);margin-bottom:.4rem;">No reviews yet</h3>
            <p style="font-size:.875rem;color:var(--text-muted,#94a3b8);margin-bottom:1.25rem;">
                After ordering, you can rate and review items from the menu page.
            </p>
            <a href="/menu.php" class="btn btn-primary">Browse Menu</a>
        </div>
    <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:1.25rem;">
            <?php foreach ($myReviews as $rev): ?>
            <?php
            $imgFile = $rev['image'] ?? '';
            $hasImg  = $imgFile && file_exists(__DIR__ . '/../uploads/menu/' . $imgFile);
            ?>
            <div class="review-card" id="review-<?= (int)$rev['id'] ?>">

                <!-- Item info -->
                <div class="review-item-row">
                    <?php if ($hasImg): ?>
                        <img src="/uploads/menu/<?= e($imgFile) ?>"
                             alt="<?= e($rev['food_name']) ?>"
                             class="review-item-img">
                    <?php else: ?>
                        <div class="review-item-img review-item-placeholder">
                            <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                        </div>
                    <?php endif; ?>
                    <div class="review-item-meta">
                        <div class="review-item-cat"><?= e($rev['category_name']) ?></div>
                        <div class="review-item-name"><?= e($rev['food_name']) ?></div>
                        <div class="review-stars" aria-label="<?= (int)$rev['rating'] ?> out of 5 stars">
                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                <span class="star <?= $s <= (int)$rev['rating'] ? 'star-filled' : 'star-empty' ?>">★</span>
                            <?php endfor; ?>
                            <span class="review-date">
                                <?= date('M j, Y', strtotime($rev['updated_at'])) ?>
                            </span>
                        </div>
                        <?php if ($rev['is_hidden']): ?>
                            <span class="badge badge-unavailable" style="margin-top:.4rem;">Hidden by admin</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Comment -->
                <?php if ($rev['comment']): ?>
                    <div class="review-comment"><?= e($rev['comment']) ?></div>
                <?php else: ?>
                    <div class="review-comment review-no-comment">No comment written.</div>
                <?php endif; ?>

                <!-- Actions -->
                <div class="review-actions">
                    <button type="button"
                            class="btn btn-secondary btn-sm"
                            onclick="openEditModal(<?= (int)$rev['id'] ?>, <?= (int)$rev['item_id'] ?>, <?= (int)$rev['rating'] ?>, <?= json_encode($rev['comment'] ?? '') ?>, <?= json_encode(e($rev['food_name'])) ?>)">
                        ✏️ Edit
                    </button>
                    <form method="POST" action="/user/review_delete.php" style="display:inline;"
                          onsubmit="return confirm('Delete this review? This cannot be undone.')">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="review_id"  value="<?= (int)$rev['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">🗑 Delete</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<!-- Edit review modal -->
<div class="modal-backdrop" id="editModal" onclick="if(event.target===this)closeEditModal()">
    <div class="modal" style="max-width:480px;">
        <button class="modal-close" onclick="closeEditModal()">✕</button>
        <div class="modal-body">
            <div class="modal-title" id="editModalTitle">Edit Review</div>

            <form id="editForm">
                <input type="hidden" name="csrf_token"    id="editCsrf"   value="<?= e($csrfToken) ?>">
                <input type="hidden" name="menu_item_id"  id="editItemId">

                <!-- Star picker -->
                <div class="star-picker" id="starPicker" aria-label="Select rating">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                        <span class="star-pick" data-val="<?= $s ?>"
                              onclick="pickStar(<?= $s ?>)">★</span>
                    <?php endfor; ?>
                </div>
                <input type="hidden" name="rating" id="editRating" value="0">
                <div id="starError" style="color:#e94560;font-size:.78rem;display:none;margin-bottom:.5rem;">
                    Please select a star rating.
                </div>

                <!-- Comment -->
                <div class="form-group" style="margin-top:.75rem;">
                    <label for="editComment">Comment <span style="color:var(--text-muted,#94a3b8);font-weight:400">(optional)</span></label>
                    <textarea id="editComment" name="comment" rows="4"
                              class="form-control"
                              placeholder="Share your thoughts about this dish…"
                              maxlength="1000"></textarea>
                </div>

                <div id="editError" style="color:#e94560;font-size:.82rem;margin-bottom:.6rem;display:none;"></div>

                <div class="modal-footer" style="margin-top:1rem;">
                    <button type="button" class="btn btn-primary" onclick="submitEdit()">Save Review</button>
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Review card */
.review-card {
    background: var(--white, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 12px;
    padding: 1.25rem;
    box-shadow: 0 1px 4px rgba(0,0,0,.07);
}
.review-item-row {
    display: flex;
    gap: 1rem;
    align-items: flex-start;
    margin-bottom: .85rem;
}
.review-item-img {
    width: 72px; height: 72px;
    border-radius: 10px;
    object-fit: cover;
    flex-shrink: 0;
}
.review-item-placeholder {
    background: #f1f5f9;
    display: flex; align-items: center; justify-content: center;
}
.review-item-placeholder svg { width: 28px; height: 28px; fill: #94a3b8; opacity:.4; }
.review-item-meta { flex: 1; }
.review-item-cat  { font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:#e94560; margin-bottom:.2rem; }
.review-item-name { font-size:.95rem; font-weight:700; color:var(--text,#1e293b); margin-bottom:.35rem; }
.review-stars     { display:flex; align-items:center; gap:.2rem; flex-wrap:wrap; }
.star-filled      { color:#f59e0b; font-size:1.1rem; }
.star-empty       { color:#d1d5db; font-size:1.1rem; }
.review-date      { font-size:.75rem; color:var(--text-muted,#94a3b8); margin-left:.4rem; }
.review-comment   { font-size:.88rem; color:var(--text-sec,#64748b); line-height:1.6; margin-bottom:.85rem; padding:.75rem; background:var(--bg,#f8fafc); border-radius:8px; border:1px solid var(--border,#e2e8f0); }
.review-no-comment{ font-style:italic; color:var(--text-muted,#94a3b8); }
.review-actions   { display:flex; gap:.5rem; flex-wrap:wrap; }

/* Star picker in modal */
.star-picker      { display:flex; gap:.35rem; margin-bottom:.25rem; cursor:pointer; }
.star-pick        { font-size:2rem; color:#d1d5db; transition:color .15s; user-select:none; }
.star-pick.active { color:#f59e0b; }
.star-pick:hover  { color:#fbbf24; }

/* Dark mode adjustments */
[data-theme="dark"] .review-card    { background:#161b22; border-color:#30363d; }
[data-theme="dark"] .review-comment { background:#0d1117; border-color:#30363d; color:#8b949e; }
[data-theme="dark"] .review-item-name { color:#e6edf3; }
[data-theme="dark"] .review-item-placeholder { background:#1c2128; }
[data-theme="dark"] .star-empty     { color:#374151; }
</style>

<script>
var CSRF = <?= json_encode(csrfToken()) ?>;

function openEditModal(reviewId, itemId, rating, comment, foodName) {
    document.getElementById('editModalTitle').textContent = 'Edit Review: ' + foodName;
    document.getElementById('editItemId').value  = itemId;
    document.getElementById('editRating').value  = rating;
    document.getElementById('editComment').value = comment || '';
    document.getElementById('editError').style.display   = 'none';
    document.getElementById('starError').style.display   = 'none';
    // Store reviewId for reference (not sent — server uses upsert)
    pickStar(rating);
    document.getElementById('editModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeEditModal() {
    document.getElementById('editModal').classList.remove('active');
    document.body.style.overflow = '';
}

function pickStar(val) {
    document.getElementById('editRating').value = val;
    var stars = document.querySelectorAll('.star-pick');
    stars.forEach(function(s) {
        s.classList.toggle('active', parseInt(s.dataset.val) <= val);
    });
}

function submitEdit() {
    var rating = parseInt(document.getElementById('editRating').value);
    if (!rating || rating < 1 || rating > 5) {
        document.getElementById('starError').style.display = 'block';
        return;
    }
    document.getElementById('starError').style.display = 'none';

    var body = new URLSearchParams({
        csrf_token:   CSRF,
        menu_item_id: document.getElementById('editItemId').value,
        rating:       rating,
        comment:      document.getElementById('editComment').value,
    });

    fetch('/user/review_save.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.error) {
            document.getElementById('editError').textContent = data.error;
            document.getElementById('editError').style.display = 'block';
        } else {
            closeEditModal();
            // Reload to reflect changes
            window.location.href = '/user/reviews.php?msg=saved';
        }
    });
}

// Hover effect on star picker
document.querySelectorAll('.star-pick').forEach(function(s) {
    s.addEventListener('mouseover', function() {
        var val = parseInt(this.dataset.val);
        document.querySelectorAll('.star-pick').forEach(function(x) {
            x.style.color = parseInt(x.dataset.val) <= val ? '#fbbf24' : '#d1d5db';
        });
    });
    s.addEventListener('mouseout', function() {
        var saved = parseInt(document.getElementById('editRating').value) || 0;
        document.querySelectorAll('.star-pick').forEach(function(x) {
            x.style.color = '';
        });
        pickStar(saved);
    });
});
</script>

<?php require_once __DIR__ . '/../customer/includes/footer.php'; ?>
</body>
</html>
