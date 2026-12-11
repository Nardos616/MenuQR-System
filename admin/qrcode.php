<?php

// ============================================================
// MenuQR - Admin QR Code Page
// Generates a QR code pointing to the customer menu (menu.php).
// The SVG is cached so it is not regenerated on every visit.
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Output\QRMarkupSVG;

requireLogin();

// --- Build the customer menu URL --------------------------
$protocol  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host      = $_SERVER['HTTP_HOST'] ?? 'localhost';
$menuUrl   = $protocol . '://' . $host . '/menu.php';

// --- Cached SVG file path ---------------------------------
$cacheDir  = __DIR__ . '/../uploads/qr/';
$cacheFile = $cacheDir . 'menu_qr.svg';

// --- Handle regenerate POST first, before generating/reading --
// This prevents reading a stale or missing file after a delete.
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['action'])
    && $_POST['action'] === 'regenerate') {
    verifyCsrf();
    if (file_exists($cacheFile)) {
        unlink($cacheFile);
    }
    header('Location: /admin/qrcode.php?regenerated=1');
    exit;
}

// --- Ensure the cache directory exists --------------------
if (!is_dir($cacheDir)) {
    mkdir($cacheDir, 0755, true);
}

// --- Generate the SVG only when no cached copy exists -----
if (!file_exists($cacheFile)) {
    $options = new QROptions([
        'outputInterface'      => QRMarkupSVG::class,
        'outputBase64'         => false,   // raw SVG markup, not a data URI
        'addQuietzone'         => true,
        'quietzoneSize'        => 4,
        'eccLevel'             => \chillerlan\QRCode\Common\EccLevel::H,
        'drawLightModules'     => true,
        'svgUseFillAttributes' => false,
        'cssClass'             => 'qr-svg',
    ]);

    $svgMarkup = (new QRCode($options))->render($menuUrl);
    file_put_contents($cacheFile, $svgMarkup);
}

// --- Read SVG from cache; fall back to error message ------
$svgContent = file_get_contents($cacheFile);
if ($svgContent === false) {
    $svgContent = '<p style="color:red;padding:1rem;">Could not read QR code file. '
                . 'Check that <code>uploads/qr/</code> is writable.</p>';
}

$flashMsg = '';
if (isset($_GET['regenerated'])) {
    $flashMsg = 'QR code regenerated successfully.';
}

$csrfToken   = csrfToken();
$activePage  = 'qrcode';
$topbarTitle = 'QR Code';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code – MenuQR Admin</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <style>
        /* ── QR page-specific styles ── */
        .qr-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            align-items: start;
            max-width: 900px;
        }

        /* The printable QR card */
        .qr-print-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            padding: 2.5rem 2rem;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
        }

        .qr-restaurant-name {
            font-size: 1.5rem;
            font-weight: 800;
            color: #1a1a2e;
            letter-spacing: -.3px;
        }

        .qr-svg-wrap {
            width: 220px;
            height: 220px;
            padding: 10px;
            background: #fff;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Style the embedded SVG */
        .qr-svg-wrap svg,
        .qr-svg-wrap .qr-svg {
            width: 200px !important;
            height: 200px !important;
            display: block;
        }

        .qr-scan-label {
            font-size: .9rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .qr-url-pill {
            font-size: .72rem;
            color: #64748b;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 999px;
            padding: .3rem .9rem;
            word-break: break-all;
        }

        .qr-accent-bar {
            width: 40px;
            height: 4px;
            background: #e94560;
            border-radius: 999px;
        }

        /* Controls card */
        .qr-controls {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
        }

        .qr-controls-header {
            padding: 1.1rem 1.5rem;
            border-bottom: 1px solid var(--border);
            font-size: 1rem;
            font-weight: 700;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: .5rem;
        }

        .qr-controls-header svg {
            width: 18px; height: 18px;
            fill: var(--brand-accent);
        }

        .qr-controls-body { padding: 1.4rem 1.5rem; }

        .qr-url-section { margin-bottom: 1.4rem; }

        .qr-url-section label {
            display: block;
            font-size: .82rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: .4rem;
        }

        .url-copy-row {
            display: flex;
            gap: .5rem;
            align-items: center;
        }

        .url-copy-row input {
            flex: 1;
            padding: .6rem .85rem;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            font-size: .82rem;
            color: var(--text-secondary);
            background: #f9fafb;
            outline: none;
            font-family: 'Courier New', monospace;
        }

        .btn-copy-url {
            background: #0f3460;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: .6rem .9rem;
            font-size: .8rem;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: opacity .2s;
            display: flex;
            align-items: center;
            gap: .4rem;
        }
        .btn-copy-url:hover { opacity: .88; }
        .btn-copy-url svg { width: 14px; height: 14px; fill: #fff; }

        .copy-feedback {
            font-size: .75rem;
            color: #16a34a;
            margin-top: .35rem;
            min-height: 1em;
            display: none;
        }

        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: .6rem;
        }

        .btn-full {
            width: 100%;
            justify-content: center;
        }

        .divider {
            border: none;
            border-top: 1px solid var(--border);
            margin: 1.2rem 0;
        }

        .danger-section h4 {
            font-size: .82rem;
            font-weight: 700;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: .5px;
            margin-bottom: .6rem;
        }

        .danger-section p {
            font-size: .78rem;
            color: var(--text-muted);
            margin-bottom: .75rem;
            line-height: 1.5;
        }

        /* Hidden canvas used for PNG export */
        #exportCanvas { display: none; }

        /* ── Print styles ────────────────────────────────── */
        @media print {
            /* Hide everything except the QR print card */
            body > *           { display: none !important; }
            .main-content      { display: block !important; margin: 0 !important; }
            .topbar,
            .page-toolbar,
            .flash,
            .qr-controls,
            .site-footer,
            .page-heading p    { display: none !important; }
            .page-body         { padding: 0 !important; }
            .page-heading h1   { display: none !important; }
            .qr-layout         { grid-template-columns: 1fr !important; max-width: 100% !important; }
            .qr-print-card     { box-shadow: none !important; border: none !important; padding: 1rem !important; }
            .qr-svg-wrap       { width: 280px !important; height: 280px !important; border: none !important; }
            .qr-svg-wrap svg,
            .qr-svg-wrap .qr-svg { width: 260px !important; height: 260px !important; }
        }

        @media (max-width: 768px) {
            .qr-layout { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content">

    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="page-body">

        <div class="page-toolbar">
            <div class="page-heading">
                <h1>QR Code</h1>
                <p>Share this QR code so customers can scan and browse your menu.</p>
            </div>
        </div>

        <?php if ($flashMsg): ?>
            <div class="flash flash-success" style="max-width:900px;">
                <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                <?= e($flashMsg) ?>
            </div>
        <?php endif; ?>

        <div class="qr-layout">

            <!-- ── Printable QR card ───────────────────── -->
            <div class="qr-print-card" id="qrPrintCard">

                <div class="qr-restaurant-name">MenuQR</div>
                <div class="qr-accent-bar"></div>
                <p class="qr-scan-label">Scan to View Our Menu</p>

                <!-- Embedded SVG QR code -->
                <div class="qr-svg-wrap" id="qrSvgWrap">
                    <?= $svgContent ?>
                </div>

                <div class="qr-url-pill"><?= e($menuUrl) ?></div>

            </div>

            <!-- ── Controls ───────────────────────────── -->
            <div class="qr-controls">
                <div class="qr-controls-header">
                    <svg viewBox="0 0 24 24"><path d="M3 3h7v7H3V3zm1 1v5h5V4H4zm1 1h3v3H5V5zM13 3h7v7h-7V3zm1 1v5h5V4h-5zm1 1h3v3h-3V5zM3 13h7v7H3v-7zm1 1v5h5v-5H4zm1 1h3v3H5v-3zm8 0h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm-4 4h2v2h-2v-2zm2 0h2v2h-2v-2zm2 0h2v2h-2v-2z"/></svg>
                    QR Code Management
                </div>
                <div class="qr-controls-body">

                    <!-- Menu URL -->
                    <div class="qr-url-section">
                        <label>Customer Menu URL</label>
                        <div class="url-copy-row">
                            <input type="text"
                                   id="menuUrlInput"
                                   value="<?= e($menuUrl) ?>"
                                   readonly>
                            <button type="button" class="btn-copy-url" onclick="copyUrl()">
                                <svg viewBox="0 0 24 24"><path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/></svg>
                                Copy
                            </button>
                        </div>
                        <div class="copy-feedback" id="copyFeedback">✓ URL copied to clipboard!</div>
                    </div>

                    <!-- Action buttons -->
                    <div class="action-buttons">

                        <button type="button" class="btn btn-primary btn-full" onclick="downloadPng()">
                            <svg viewBox="0 0 24 24"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z"/></svg>
                            Download as PNG
                        </button>

                        <button type="button" class="btn btn-secondary btn-full" onclick="window.print()">
                            <svg viewBox="0 0 24 24"><path d="M19 8H5c-1.66 0-3 1.34-3 3v6h4v4h12v-4h4v-6c0-1.66-1.34-3-3-3zm-3 11H8v-5h8v5zm3-7c-.55 0-1-.45-1-1s.45-1 1-1 1 .45 1 1-.45 1-1 1zm-1-9H6v4h12V3z"/></svg>
                            Print QR Code
                        </button>

                    </div>

                    <hr class="divider">

                    <!-- Regenerate -->
                    <div class="danger-section">
                        <h4>Regenerate</h4>
                        <p>Use this only if your menu URL has changed (e.g. you moved to a live server). The existing QR code will be replaced.</p>
                        <form method="POST" action="/admin/qrcode.php">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action"     value="regenerate">
                            <button type="submit" class="btn btn-danger btn-full" onclick="return confirm('Regenerate the QR code? Any printed copies will stop working.')">
                                <svg viewBox="0 0 24 24"><path d="M17.65 6.35C16.2 4.9 14.21 4 12 4c-4.42 0-7.99 3.58-7.99 8s3.57 8 7.99 8c3.73 0 6.84-2.55 7.73-6h-2.08c-.82 2.33-3.04 4-5.65 4-3.31 0-6-2.69-6-6s2.69-6 6-6c1.66 0 3.14.69 4.22 1.78L13 11h7V4l-2.35 2.35z"/></svg>
                                Regenerate QR Code
                            </button>
                        </form>
                    </div>

                </div>
            </div>

        </div>
        <!-- /qr-layout -->

    </main>
</div>

<!-- Hidden canvas for PNG export -->
<canvas id="exportCanvas"></canvas>

<?php require_once __DIR__ . '/includes/sidebar_js.php'; ?>
<script>
// Copy the menu URL to the clipboard
function copyUrl() {
    const input    = document.getElementById('menuUrlInput');
    const feedback = document.getElementById('copyFeedback');
    input.select();
    navigator.clipboard.writeText(input.value).then(function () {
        feedback.style.display = 'block';
        setTimeout(function () { feedback.style.display = 'none'; }, 2500);
    }).catch(function () {
        // Fallback for older browsers
        document.execCommand('copy');
        feedback.style.display = 'block';
        setTimeout(function () { feedback.style.display = 'none'; }, 2500);
    });
}

// Convert the SVG QR code to PNG and trigger a download
function downloadPng() {
    const svgEl  = document.querySelector('#qrSvgWrap svg');
    const canvas = document.getElementById('exportCanvas');
    const size   = 600;   // PNG output size in pixels

    canvas.width  = size;
    canvas.height = size;

    const ctx  = canvas.getContext('2d');
    const img  = new Image();

    // Serialise the SVG to a data URL
    const serializer = new XMLSerializer();
    let svgStr = serializer.serializeToString(svgEl);

    // Ensure the SVG has explicit width/height for the canvas
    svgStr = svgStr.replace(/(<svg[^>]*?)(\s*>)/, '$1 width="' + size + '" height="' + size + '"$2');

    const svgBlob = new Blob([svgStr], { type: 'image/svg+xml;charset=utf-8' });
    const url     = URL.createObjectURL(svgBlob);

    img.onload = function () {
        // White background (QR codes need contrast against white)
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, size, size);
        ctx.drawImage(img, 0, 0, size, size);
        URL.revokeObjectURL(url);

        // Trigger download
        const link    = document.createElement('a');
        link.download = 'menuqr-code.png';
        link.href     = canvas.toDataURL('image/png');
        link.click();
    };

    img.onerror = function () {
        alert('Could not export the QR code. Please try using the Print option instead.');
    };

    img.src = url;
}
</script>

</body>
</html>
