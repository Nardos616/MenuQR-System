<?php
// ============================================================
// MenuQR - Admin: Edit / Create Customization Group
// ============================================================

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireLogin();

$groupId   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit    = $groupId > 0;
$group     = null;
$options   = [];
$assigned  = [];
$available = [];

if ($isEdit) {
    // Load group
    $gs = $pdo->prepare("SELECT * FROM customization_groups WHERE id = ?");
    $gs->execute([$groupId]);
    $group = $gs->fetch();
    if (!$group) {
        header('Location: /admin/customization_groups.php?error=not_found');
        exit;
    }
    // Load options
    $os = $pdo->prepare(
        "SELECT * FROM customization_options WHERE group_id = ? ORDER BY sort_order, id"
    );
    $os->execute([$groupId]);
    $options = $os->fetchAll();
    // Currently assigned menu items
    $as = $pdo->prepare(
        "SELECT m.id, m.food_name
         FROM menu_item_customizations mic
         JOIN menu_items m ON m.id = mic.menu_item_id
         WHERE mic.group_id = ?
         ORDER BY m.food_name"
    );
    $as->execute([$groupId]);
    $assigned = $as->fetchAll();
    $assignedIds = array_column($assigned, 'id');
    // Available items to assign (available and not yet assigned)
    $avStmt = $pdo->prepare(
        "SELECT id, food_name FROM menu_items WHERE availability = 1 ORDER BY food_name"
    );
    $avStmt->execute();
    foreach ($avStmt->fetchAll() as $m) {
        if (!in_array($m['id'], $assignedIds)) {
            $available[] = $m;
        }
    }
}

// Flash
$flashMsg  = '';
$flashType = 'flash-success';
if (!empty($_GET['msg'])) {
    $flashMsg = match($_GET['msg']) {
        'option_saved'   => 'Option saved.',
        'option_deleted' => 'Option deleted.',
        'assigned'       => 'Menu item assigned.',
        'unassigned'     => 'Menu item unassigned.',
        default          => ''
    };
}
if (!empty($_GET['error'])) {
    $flashType = 'flash-error';
    $flashMsg  = match($_GET['error']) {
        'option_name'  => 'Option name is required.',
        'option_price' => 'Extra price must be a number >= 0.',
        'group_req'    => 'Group not found.',
        default        => 'An error occurred.'
    };
}

// Pre-fill on validation failure (redirected back with GET params for simple cases)
$formName       = $group['name']        ?? '';
$formDesc       = $group['description'] ?? '';
$formType       = $group['type']        ?? 'radio';
$formRequired   = $group['is_required'] ?? 0;
$formMin        = $group['min_select']  ?? 0;
$formMax        = $group['max_select']  ?? 1;
$formSort       = $group['sort_order']  ?? 0;

$csrfToken   = csrfToken();
$activePage  = 'customization';
$topbarTitle = $isEdit ? 'Edit Group' : 'New Group';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Edit Group' : 'New Group' ?> – MenuQR Admin</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="main-content">

    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="page-body">

        <div class="page-toolbar">
            <div class="page-heading">
                <h1><?= $isEdit ? 'Edit Group: ' . e($group['name']) : 'New Customization Group' ?></h1>
                <p><?= $isEdit ? 'Update the group settings, options, and assignments.' : 'Create a new group of customization options.' ?></p>
            </div>
            <a href="/admin/customization_groups.php" class="btn btn-secondary">← Back</a>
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

        <!-- Group form -->
        <div class="cust-form-section">
            <h3>Group Settings</h3>
            <form method="POST" action="/admin/customization_group_save.php">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action"     value="save">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="group_id" value="<?= (int)$groupId ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="name">Group Name <span style="color:#e74c3c">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" required
                           maxlength="100" value="<?= e($formName) ?>" placeholder="e.g. Size, Toppings">
                </div>

                <div class="form-group">
                    <label for="description">Description (optional)</label>
                    <input type="text" id="description" name="description" class="form-control"
                           maxlength="255" value="<?= e($formDesc) ?>" placeholder="Short description">
                </div>

                <div style="display:flex;gap:1rem;flex-wrap:wrap;">
                    <div class="form-group" style="flex:1;min-width:140px;">
                        <label for="type">Selection Type</label>
                        <select id="type" name="type" class="form-control">
                            <option value="radio"    <?= $formType === 'radio'    ? 'selected' : '' ?>>Radio (pick one)</option>
                            <option value="checkbox" <?= $formType === 'checkbox' ? 'selected' : '' ?>>Checkbox (pick many)</option>
                        </select>
                    </div>
                    <div class="form-group" style="flex:1;min-width:140px;">
                        <label for="is_required">Required?</label>
                        <div style="padding-top:.5rem;">
                            <label style="display:flex;align-items:center;gap:.4rem;cursor:pointer;">
                                <input type="checkbox" id="is_required" name="is_required" value="1"
                                       <?= $formRequired ? 'checked' : '' ?>>
                                Customer must make a selection
                            </label>
                        </div>
                    </div>
                </div>

                <div style="display:flex;gap:1rem;flex-wrap:wrap;">
                    <div class="form-group" style="flex:1;min-width:120px;">
                        <label for="min_select">Min Selections</label>
                        <input type="number" id="min_select" name="min_select" class="form-control"
                               min="0" value="<?= (int)$formMin ?>">
                    </div>
                    <div class="form-group" style="flex:1;min-width:120px;">
                        <label for="max_select">Max Selections <small style="color:var(--text-muted)">(0 = unlimited)</small></label>
                        <input type="number" id="max_select" name="max_select" class="form-control"
                               min="0" value="<?= (int)$formMax ?>">
                    </div>
                    <div class="form-group" style="flex:1;min-width:120px;">
                        <label for="sort_order">Sort Order</label>
                        <input type="number" id="sort_order" name="sort_order" class="form-control"
                               min="0" value="<?= (int)$formSort ?>">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <?= $isEdit ? 'Save Changes' : 'Create Group' ?>
                </button>
            </form>
        </div>

        <?php if ($isEdit): ?>

        <!-- Options section -->
        <div class="cust-form-section">
            <h3>Options</h3>

            <?php if (!empty($options)): ?>
            <div class="data-table-wrap" style="margin-bottom:1.5rem;">
                <table class="data-table cust-admin-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Extra Price (Birr)</th>
                            <th>Default</th>
                            <th>Active</th>
                            <th>Sort</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($options as $opt): ?>
                        <tr>
                            <td><?= e($opt['name']) ?></td>
                            <td><?= number_format((float)$opt['extra_price'], 2) ?></td>
                            <td><?= $opt['is_default'] ? '✓' : '' ?></td>
                            <td><?= $opt['is_active']
                                    ? '<span class="badge badge-available">Yes</span>'
                                    : '<span class="badge badge-unavailable">No</span>' ?></td>
                            <td><?= (int)$opt['sort_order'] ?></td>
                            <td>
                                <div class="action-group">
                                    <button type="button" class="btn btn-warning btn-sm"
                                            onclick="editOption(<?= (int)$opt['id'] ?>,
                                                '<?= e(addslashes($opt['name'])) ?>',
                                                '<?= number_format((float)$opt['extra_price'], 2) ?>',
                                                <?= (int)$opt['is_default'] ?>,
                                                <?= (int)$opt['is_active'] ?>,
                                                <?= (int)$opt['sort_order'] ?>)">
                                        <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04a1 1 0 000-1.41l-2.34-2.34a1 1 0 00-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                        Edit
                                    </button>
                                    <form method="POST" action="/admin/customization_option_delete.php"
                                          style="display:inline;"
                                          onsubmit="return confirm('Delete option <?= e(addslashes($opt['name'])) ?>?')">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="option_id"  value="<?= (int)$opt['id'] ?>">
                                        <input type="hidden" name="group_id"   value="<?= (int)$groupId ?>">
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

            <!-- Add / Edit option form -->
            <div style="background:var(--hover-bg,#f8f9fa);border-radius:8px;padding:1rem;" id="optionFormWrap">
                <h4 style="font-size:.9rem;font-weight:700;margin-bottom:.75rem;" id="optionFormTitle">Add New Option</h4>
                <form method="POST" action="/admin/customization_option_save.php" id="optionForm">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="group_id"   value="<?= (int)$groupId ?>">
                    <input type="hidden" name="option_id"  value="" id="optionIdField">

                    <div style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:flex-end;">
                        <div class="form-group" style="flex:2;min-width:160px;margin-bottom:0;">
                            <label for="opt_name">Option Name <span style="color:#e74c3c">*</span></label>
                            <input type="text" id="opt_name" name="name" class="form-control"
                                   maxlength="100" placeholder="e.g. Large, Extra Cheese" required>
                        </div>
                        <div class="form-group" style="flex:1;min-width:120px;margin-bottom:0;">
                            <label for="opt_price">Extra Price (Birr)</label>
                            <input type="number" id="opt_price" name="extra_price" class="form-control"
                                   min="0" step="0.01" value="0.00">
                        </div>
                        <div class="form-group" style="flex:1;min-width:80px;margin-bottom:0;">
                            <label for="opt_sort">Sort</label>
                            <input type="number" id="opt_sort" name="sort_order" class="form-control"
                                   min="0" value="0">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>&nbsp;</label>
                            <div style="display:flex;gap:.75rem;padding-top:.25rem;">
                                <label style="display:flex;align-items:center;gap:.3rem;cursor:pointer;font-size:.85rem;">
                                    <input type="checkbox" id="opt_default" name="is_default" value="1"> Default
                                </label>
                                <label style="display:flex;align-items:center;gap:.3rem;cursor:pointer;font-size:.85rem;">
                                    <input type="checkbox" id="opt_active" name="is_active" value="1" checked> Active
                                </label>
                            </div>
                        </div>
                        <div style="margin-bottom:0;display:flex;gap:.5rem;">
                            <button type="submit" class="btn btn-primary" id="optionSubmitBtn">Add Option</button>
                            <button type="button" class="btn btn-secondary" id="optionCancelBtn"
                                    onclick="resetOptionForm()" style="display:none;">Cancel</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Assigned menu items section -->
        <div class="cust-form-section">
            <h3>Assigned Menu Items</h3>

            <?php if (!empty($assigned)): ?>
            <div class="data-table-wrap" style="margin-bottom:1.5rem;">
                <table class="data-table cust-admin-table">
                    <thead><tr><th>Item</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($assigned as $a): ?>
                        <tr>
                            <td><?= e($a['food_name']) ?></td>
                            <td>
                                <form method="POST" action="/admin/customization_group_save.php"
                                      style="display:inline;"
                                      onsubmit="return confirm('Unassign <?= e(addslashes($a['food_name'])) ?>?')">
                                    <input type="hidden" name="csrf_token"    value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action"        value="unassign">
                                    <input type="hidden" name="group_id"      value="<?= (int)$groupId ?>">
                                    <input type="hidden" name="menu_item_id"  value="<?= (int)$a['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Unassign</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <p style="color:var(--text-muted);font-size:.85rem;margin-bottom:1rem;">This group is not assigned to any menu items yet.</p>
            <?php endif; ?>

            <?php if (!empty($available)): ?>
            <form method="POST" action="/admin/customization_group_save.php" style="display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap;">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="action"    value="assign">
                <input type="hidden" name="group_id"  value="<?= (int)$groupId ?>">
                <div class="form-group" style="flex:1;min-width:200px;margin-bottom:0;">
                    <label for="assign_item">Assign to Menu Item</label>
                    <select id="assign_item" name="menu_item_id" class="form-control" required>
                        <option value="">— Select an item —</option>
                        <?php foreach ($available as $m): ?>
                            <option value="<?= (int)$m['id'] ?>"><?= e($m['food_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="margin-bottom:0;">
                    <button type="submit" class="btn btn-primary">Assign</button>
                </div>
            </form>
            <?php else: ?>
                <p style="color:var(--text-muted);font-size:.82rem;">All available menu items are already assigned to this group.</p>
            <?php endif; ?>
        </div>

        <?php endif; ?>

    </main>
</div>

<?php require_once __DIR__ . '/includes/sidebar_js.php'; ?>
<script>
// Populate option edit form inline
function editOption(id, name, price, isDef, isAct, sort) {
    document.getElementById('optionIdField').value     = id;
    document.getElementById('opt_name').value          = name;
    document.getElementById('opt_price').value         = price;
    document.getElementById('opt_sort').value          = sort;
    document.getElementById('opt_default').checked     = isDef === 1;
    document.getElementById('opt_active').checked      = isAct === 1;
    document.getElementById('optionFormTitle').textContent = 'Edit Option';
    document.getElementById('optionSubmitBtn').textContent = 'Save Option';
    document.getElementById('optionCancelBtn').style.display = '';
    document.getElementById('optionFormWrap').scrollIntoView({ behavior: 'smooth' });
}
// Reset to "add" state
function resetOptionForm() {
    document.getElementById('optionIdField').value     = '';
    document.getElementById('opt_name').value          = '';
    document.getElementById('opt_price').value         = '0.00';
    document.getElementById('opt_sort').value          = '0';
    document.getElementById('opt_default').checked     = false;
    document.getElementById('opt_active').checked      = true;
    document.getElementById('optionFormTitle').textContent = 'Add New Option';
    document.getElementById('optionSubmitBtn').textContent = 'Add Option';
    document.getElementById('optionCancelBtn').style.display = 'none';
}
</script>
</body>
</html>
