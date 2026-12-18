<?php
// ============================================================
// MenuQR - Admin: Customization Groups List
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

// Fetch all groups with option counts
$stmt = $pdo->query(
    "SELECT g.*, COUNT(o.id) AS option_count
     FROM customization_groups g
     LEFT JOIN customization_options o ON o.group_id = g.id
     GROUP BY g.id
     ORDER BY g.sort_order, g.id"
);
$groups = $stmt->fetchAll();

$csrfToken   = csrfToken();
$activePage  = 'customization';
$topbarTitle = 'Customization';

// Flash message
$flashMsg  = '';
$flashType = 'flash-success';
if (!empty($_GET['msg'])) {
    $flashMsg = match($_GET['msg']) {
        'saved'   => 'Customization group saved.',
        'deleted' => 'Customization group deleted.',
        default   => ''
    };
}
if (!empty($_GET['error'])) {
    $flashType = 'flash-error';
    $flashMsg  = match($_GET['error']) {
        'invalid_action' => 'Invalid action.',
        'not_found'      => 'Group not found.',
        default          => 'An error occurred.'
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customization – MenuQR Admin</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content">

    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="page-body">

        <div class="page-toolbar">
            <div class="page-heading">
                <h1>Customization Groups</h1>
                <p>Define and manage option groups (size, toppings, etc.) for menu items.</p>
            </div>
            <a href="/admin/customization_group_edit.php" class="btn btn-primary">
                <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                Add New Group
            </a>
        </div>

        <?php if ($flashMsg): ?>
            <div class="flash <?= $flashType ?>">
                <svg viewBox="0 0 24 24">
                    <?php if ($flashType === 'flash-success'): ?>
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                    <?php else: ?>
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                    <?php endif; ?>
                </svg>
                <?= e($flashMsg) ?>
            </div>
        <?php endif; ?>

        <div class="content-card">
            <div class="content-card-header">
                <h2>
                    <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 14v-4H7l5-8v4h4l-5 8z"/></svg>
                    All Groups
                </h2>
                <span class="card-badge"><?= count($groups) ?></span>
            </div>

            <?php if (empty($groups)): ?>
                <div class="empty-state">
                    <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 14v-4H7l5-8v4h4l-5 8z"/></svg>
                    <h3>No customization groups yet.</h3>
                    <p>Click "Add New Group" to create your first group (e.g. Size, Toppings).</p>
                </div>
            <?php else: ?>
            <div class="data-table-wrap">
                <table class="data-table cust-admin-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Required</th>
                            <th>Min / Max</th>
                            <th>Options</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($groups as $g): ?>
                        <tr>
                            <td>
                                <div style="font-weight:600;"><?= e($g['name']) ?></div>
                                <?php if ($g['description']): ?>
                                    <div style="font-size:.78rem;color:var(--text-muted);"><?= e($g['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge-available"><?= e(ucfirst($g['type'])) ?></span></td>
                            <td><?= $g['is_required'] ? '<span class="badge badge-unavailable">Yes</span>' : '<span style="color:var(--text-muted)">No</span>' ?></td>
                            <td><?= (int)$g['min_select'] ?> / <?= (int)$g['max_select'] === 0 ? '∞' : (int)$g['max_select'] ?></td>
                            <td><span class="option-badge"><?= (int)$g['option_count'] ?></span></td>
                            <td>
                                <div class="action-group">
                                    <a href="/admin/customization_group_edit.php?id=<?= (int)$g['id'] ?>"
                                       class="btn btn-warning btn-sm">
                                        <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04a1 1 0 000-1.41l-2.34-2.34a1 1 0 00-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                        Edit
                                    </a>
                                    <form method="POST" action="/admin/customization_group_save.php" style="display:inline;"
                                          onsubmit="return confirm('Delete group <?= e(addslashes($g['name'])) ?> and all its options? This cannot be undone.')">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="action"    value="delete">
                                        <input type="hidden" name="group_id"  value="<?= (int)$g['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>

    </main>
</div>

<?php require_once __DIR__ . '/includes/sidebar_js.php'; ?>
</body>
</html>
