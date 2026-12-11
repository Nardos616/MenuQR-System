<?php
// ============================================================
// MenuQR - Contact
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
    <title>Contact – MenuQR</title>
</head>
<body>

<?php require_once __DIR__ . '/customer/includes/header.php'; ?>

<div class="page-header">
    <h1>Contact Us</h1>
    <p>We'd love to hear from you.</p>
</div>

<div class="section">
    <div class="breadcrumb">
        <a href="/index.php">Home</a>
        <span class="breadcrumb-sep">›</span>
        <span>Contact</span>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:1.5rem;">

        <div class="contact-info-card">
            <h2>Get in Touch</h2>
            <p>Reach us through any of the channels below. We're happy to help with reservations, feedback, or any questions you have.</p>

            <div class="contact-row">
                <div class="contact-icon">
                    <svg viewBox="0 0 24 24"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg>
                </div>
                <div>
                    <div class="contact-label">Phone</div>
                    <div class="contact-value">+1 (555) 000-0000</div>
                </div>
            </div>

            <div class="contact-row">
                <div class="contact-icon">
                    <svg viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
                </div>
                <div>
                    <div class="contact-label">Email</div>
                    <div class="contact-value">hello@menuqr.example</div>
                </div>
            </div>

            <div class="contact-row">
                <div class="contact-icon">
                    <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                </div>
                <div>
                    <div class="contact-label">Address</div>
                    <div class="contact-value">123 Main Street, City, ST 00000</div>
                </div>
            </div>
        </div>

        <div class="contact-info-card">
            <h2>Opening Hours</h2>
            <p>Visit us during our opening hours. We look forward to welcoming you.</p>

            <div class="contact-row">
                <div class="contact-icon">
                    <svg viewBox="0 0 24 24"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z"/></svg>
                </div>
                <div>
                    <div class="contact-label">Monday – Friday</div>
                    <div class="contact-value">10:00 AM – 10:00 PM</div>
                </div>
            </div>

            <div class="contact-row">
                <div class="contact-icon">
                    <svg viewBox="0 0 24 24"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z"/></svg>
                </div>
                <div>
                    <div class="contact-label">Saturday – Sunday</div>
                    <div class="contact-value">9:00 AM – 11:00 PM</div>
                </div>
            </div>

            <div class="contact-row">
                <div class="contact-icon">
                    <svg viewBox="0 0 24 24"><path d="M12 2C6.47 2 2 6.47 2 12s4.47 10 10 10 10-4.47 10-10S17.53 2 12 2zm5 13.59L15.59 17 12 13.41 8.41 17 7 15.59 10.59 12 7 8.41 8.41 7 12 10.59 15.59 7 17 8.41 13.41 12 17 15.59z"/></svg>
                </div>
                <div>
                    <div class="contact-label">Closed</div>
                    <div class="contact-value">Public Holidays</div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/customer/includes/footer.php'; ?>
</body>
</html>
