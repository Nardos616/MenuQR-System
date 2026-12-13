<?php

// ============================================================
// MenuQR - Admin Registration
// PERMANENTLY CLOSED. Single-admin system.
// ============================================================

http_response_code(403);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Registration Closed – MenuQR</title>
    <link rel="stylesheet" href="/assets/css/auth.css">
</head>
<body>
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo">
                <svg viewBox="0 0 24 24">
                    <path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zM13 3h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 13h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm8 0h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm-4 4h2v2h-2v-2zm2 0h2v2h-2v-2zm2 0h2v2h-2v-2z"/>
                </svg>
            </div>
            <h1>MenuQR</h1>
            <p>Admin Registration Closed</p>
        </div>
        <div class="alert alert-warning">
            This system operates with a single administrator account.
            Public admin registration is permanently disabled.<br><br>
            Please <a href="/admin/login.php">sign in</a> instead.
        </div>
    </div>
</body>
</html>
