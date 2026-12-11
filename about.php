<?php
// ============================================================
// MenuQR - About Us
// ============================================================

if (!defined('MENUQR_AUTH_LOADED')) {
    require_once __DIR__ . '/config/auth.php';
    define('MENUQR_AUTH_LOADED', true);
}
if (!defined('MENUQR_DB_LOADED')) {
    require_once __DIR__ . '/config/database.php';
    define('MENUQR_DB_LOADED', true);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us – MenuQR</title>
</head>
<body>

<?php require_once __DIR__ . '/customer/includes/header.php'; ?>

<div class="page-header">
    <h1>About Us</h1>
    <p>Get to know the story behind MenuQR.</p>
</div>

<div class="section">
    <div class="breadcrumb">
        <a href="/index.php">Home</a>
        <span class="breadcrumb-sep">›</span>
        <span>About Us</span>
    </div>

    <div class="about-grid">
        <!-- Our Story -->
        <div class="about-text-card">
            <h2>Our Story</h2>
            <p>
                Welcome to <strong>MenuQR</strong> — where great food meets modern convenience.
                We are a restaurant dedicated to delivering fresh, flavourful dishes crafted
                with the finest local ingredients.
            </p>
            <p>
                Founded with a passion for exceptional dining experiences, our team works hard
                every day to bring you meals that delight the senses. From hearty classics to
                seasonal specials, every dish on our menu is made with care.
            </p>
            <p>
                Our digital ordering system is designed to make your experience seamless —
                whether you're dining in with us or ordering a takeaway. Scan a QR code,
                browse our full menu, and place your order in seconds.
            </p>
        </div>

        <!-- Mission -->
        <div class="about-text-card">
            <h2>Our Mission</h2>
            <p>
                Our mission is simple: <strong>great food, served efficiently, every time.</strong>
                We believe dining out should be stress-free and enjoyable from the first tap
                to the last bite.
            </p>
            <p>
                We are committed to:
            </p>
            <ul style="list-style:disc;padding-left:1.25rem;margin-top:.5rem;font-size:.9rem;color:var(--text-sec);line-height:1.8;">
                <li>Using fresh, quality ingredients in every dish.</li>
                <li>Offering a convenient, digital-first ordering experience.</li>
                <li>Providing friendly and attentive service.</li>
                <li>Continuously improving our menu based on your feedback.</li>
                <li>Creating a welcoming atmosphere for every guest.</li>
            </ul>
        </div>

        <!-- Why MenuQR -->
        <div class="about-text-card" style="grid-column:1/-1;">
            <h2>Why MenuQR?</h2>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:1.25rem;margin-top:.75rem;">
                <div style="background:var(--bg);border-radius:var(--radius);padding:1.25rem;">
                    <div style="font-size:2rem;margin-bottom:.5rem;">📱</div>
                    <strong style="display:block;margin-bottom:.3rem;">Scan & Order</strong>
                    <p style="font-size:.85rem;color:var(--text-sec);">No app download needed — just scan the QR code at your table.</p>
                </div>
                <div style="background:var(--bg);border-radius:var(--radius);padding:1.25rem;">
                    <div style="font-size:2rem;margin-bottom:.5rem;">🍽️</div>
                    <strong style="display:block;margin-bottom:.3rem;">Full Digital Menu</strong>
                    <p style="font-size:.85rem;color:var(--text-sec);">Browse our complete menu with photos, descriptions, and prices.</p>
                </div>
                <div style="background:var(--bg);border-radius:var(--radius);padding:1.25rem;">
                    <div style="font-size:2rem;margin-bottom:.5rem;">📦</div>
                    <strong style="display:block;margin-bottom:.3rem;">Real-Time Tracking</strong>
                    <p style="font-size:.85rem;color:var(--text-sec);">Follow your order from placement to ready — step by step.</p>
                </div>
                <div style="background:var(--bg);border-radius:var(--radius);padding:1.25rem;">
                    <div style="font-size:2rem;margin-bottom:.5rem;">❤️</div>
                    <strong style="display:block;margin-bottom:.3rem;">Save Favourites</strong>
                    <p style="font-size:.85rem;color:var(--text-sec);">Heart your favourite dishes and reorder them in one click.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/customer/includes/footer.php'; ?>
</body>
</html>
