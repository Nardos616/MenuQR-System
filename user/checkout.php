<?php
// ============================================================
// MenuQR - Checkout
// ============================================================

if (!defined('MENUQR_AUTH_LOADED')) {
    require_once __DIR__ . '/../config/auth.php';
    define('MENUQR_AUTH_LOADED', true);
}
if (!defined('MENUQR_DB_LOADED')) {
    require_once __DIR__ . '/../config/database.php';
    define('MENUQR_DB_LOADED', true);
}
if (!function_exists('calculateCustomizationExtra')) {
    require_once __DIR__ . '/../config/customization.php';
}

if (empty($_SESSION['user_id'])) {
    header('Location: /admin/login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

// Fetch user record
$userStmt = $pdo->prepare("SELECT full_name, phone FROM users WHERE id = ?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

// Fetch cart
function fetchCart(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare(
        "SELECT ci.quantity, ci.customization_data,
                m.id AS item_id, m.food_name, m.price, m.availability
         FROM cart_items ci
         JOIN menu_items m ON ci.menu_item_id = m.id
         WHERE ci.user_id = ?"
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

$cartItems = fetchCart($pdo, $userId);

if (empty($cartItems)) {
    header('Location: /user/cart.php');
    exit;
}

// Server-side total (re-verified prices from DB)
$serverTotal = 0.0;
foreach ($cartItems as $ci) {
    $custData  = !empty($ci['customization_data']) ? json_decode($ci['customization_data'], true) : null;
    $optionIds = ($custData && !empty($custData['option_ids'])) ? array_map('intval', $custData['option_ids']) : [];
    $extra     = empty($optionIds) ? 0.0 : calculateCustomizationExtra($pdo, $ci['item_id'], $optionIds);
    $serverTotal += ((float)$ci['price'] + $extra) * (int)$ci['quantity'];
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verifyCsrf();

    // Re-fetch cart and prices from DB
    $cartItems   = fetchCart($pdo, $userId);
    if (empty($cartItems)) {
        header('Location: /user/cart.php');
        exit;
    }
    // Recalculate server total using DB prices + DB-verified customization extras
    $serverTotal = 0.0;
    foreach ($cartItems as $ci) {
        $custData  = !empty($ci['customization_data']) ? json_decode($ci['customization_data'], true) : null;
        $optionIds = ($custData && !empty($custData['option_ids'])) ? array_map('intval', $custData['option_ids']) : [];
        $extra     = empty($optionIds) ? 0.0 : calculateCustomizationExtra($pdo, $ci['item_id'], $optionIds);
        $serverTotal += ((float)$ci['price'] + $extra) * (int)$ci['quantity'];
    }

    $orderType   = $_POST['order_type']            ?? '';
    $tableNumber = trim($_POST['table_number']     ?? '');
    $custName    = trim($_POST['customer_name']    ?? '');
    $custPhone   = trim($_POST['customer_phone']   ?? '');
    $instructions= trim($_POST['special_instructions'] ?? '');

    if (!in_array($orderType, ['dine_in', 'takeaway'])) {
        $errors['order_type'] = 'Please select an order type.';
    }
    if ($orderType === 'dine_in' && $tableNumber === '') {
        $errors['table_number'] = 'Table number is required for dine-in orders.';
    }
    if ($orderType === 'takeaway') {
        if ($custName === '') $errors['customer_name']  = 'Your name is required for takeaway.';
        if ($custPhone === '') $errors['customer_phone'] = 'Your phone number is required for takeaway.';
    }

    if (empty($errors)) {
        // For dine-in, use session user's name/phone as defaults if not provided
        if ($orderType === 'dine_in') {
            $custName  = $user['full_name'] ?? 'Guest';
            $custPhone = $user['phone']     ?? '';
        }

        $orderNumber = 'ORD-' . strtoupper(substr(uniqid(), -8));

        $insOrder = $pdo->prepare(
            "INSERT INTO orders
                (user_id, order_number, order_type, table_number, customer_name, customer_phone,
                 special_instructions, total_amount, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
        );
        $insOrder->execute([
            $userId,
            $orderNumber,
            $orderType,
            $orderType === 'dine_in' ? $tableNumber : null,
            $custName,
            $custPhone,
            $instructions ?: null,
            $serverTotal,
        ]);
        $orderId = (int)$pdo->lastInsertId();

        // Insert order items using DB prices
        $insItem = $pdo->prepare(
            "INSERT INTO order_items (order_id, menu_item_id, item_name, quantity, unit_price, subtotal, customization_extra)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $insCustomization = $pdo->prepare(
            "INSERT INTO order_item_customizations (order_item_id, group_name, option_name, extra_price)
             VALUES (?, ?, ?, ?)"
        );
        foreach ($cartItems as $ci) {
            $custData  = !empty($ci['customization_data']) ? json_decode($ci['customization_data'], true) : null;
            $optionIds = ($custData && !empty($custData['option_ids'])) ? array_map('intval', $custData['option_ids']) : [];
            $extra     = empty($optionIds) ? 0.0 : calculateCustomizationExtra($pdo, $ci['item_id'], $optionIds);
            $unitPrice = (float)$ci['price'] + $extra;
            $qty       = (int)$ci['quantity'];
            $insItem->execute([
                $orderId,
                $ci['item_id'],
                $ci['food_name'],
                $qty,
                $unitPrice,
                $unitPrice * $qty,
                $extra,
            ]);
            $orderItemId = (int)$pdo->lastInsertId();
            // Store each selected option in order_item_customizations
            if (!empty($optionIds)) {
                $phs    = implode(',', array_fill(0, count($optionIds), '?'));
                $optSt  = $pdo->prepare(
                    "SELECT co.name AS option_name, co.extra_price, cg.name AS group_name
                     FROM customization_options co
                     INNER JOIN customization_groups cg ON cg.id = co.group_id
                     WHERE co.id IN ($phs)"
                );
                $optSt->execute($optionIds);
                foreach ($optSt->fetchAll() as $optRow) {
                    $insCustomization->execute([
                        $orderItemId,
                        $optRow['group_name'],
                        $optRow['option_name'],
                        $optRow['extra_price'],
                    ]);
                }
            }
        }

        // Clear cart
        $delCart = $pdo->prepare("DELETE FROM cart_items WHERE user_id = ?");
        $delCart->execute([$userId]);

        header('Location: /user/order_confirmation.php?order_number=' . urlencode($orderNumber));
        exit;
    }

    // Keep POST values for re-render
    $orderType   = $_POST['order_type']            ?? '';
    $tableNumber = trim($_POST['table_number']     ?? '');
    $custName    = trim($_POST['customer_name']    ?? '');
    $custPhone   = trim($_POST['customer_phone']   ?? '');
    $instructions= trim($_POST['special_instructions'] ?? '');
} else {
    $orderType    = '';
    $tableNumber  = e($_GET['table'] ?? '');
    $custName     = $user['full_name'] ?? '';
    $custPhone    = $user['phone']     ?? '';
    $instructions = '';
}

$csrfToken = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout – MenuQR</title>
</head>
<body>

<?php require_once __DIR__ . '/../customer/includes/header.php'; ?>

<div class="page-header">
    <h1>Checkout</h1>
    <p>Review your order and confirm your details.</p>
</div>

<div class="section">
    <div class="breadcrumb">
        <a href="/index.php">Home</a>
        <span class="breadcrumb-sep">›</span>
        <a href="/user/cart.php">Cart</a>
        <span class="breadcrumb-sep">›</span>
        <span>Checkout</span>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul><?php foreach ($errors as $e_): ?><li><?= e($e_) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <form method="POST" action="/user/checkout.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="checkout-layout">
            <!-- Form -->
            <div>
                <!-- Order type -->
                <div class="checkout-form-card" style="margin-bottom:1.25rem;">
                    <div class="checkout-section-title">Order Type</div>
                    <?php if (isset($errors['order_type'])): ?>
                        <span class="field-error" style="margin-bottom:.75rem;display:block;"><?= e($errors['order_type']) ?></span>
                    <?php endif; ?>
                    <div class="order-type-radios">
                        <div class="order-type-radio">
                            <input type="radio" name="order_type" id="ot_dine" value="dine_in"
                                   <?= $orderType === 'dine_in' ? 'checked' : '' ?>
                                   onchange="toggleOrderType('dine_in')">
                            <label class="order-type-label" for="ot_dine">
                                <span class="ot-icon">🪑</span>
                                Dine-In
                            </label>
                        </div>
                        <div class="order-type-radio">
                            <input type="radio" name="order_type" id="ot_take" value="takeaway"
                                   <?= $orderType === 'takeaway' ? 'checked' : '' ?>
                                   onchange="toggleOrderType('takeaway')">
                            <label class="order-type-label" for="ot_take">
                                <span class="ot-icon">🥡</span>
                                Takeaway
                            </label>
                        </div>
                    </div>

                    <!-- Dine-in fields -->
                    <div id="dineInFields" style="<?= $orderType === 'takeaway' ? 'display:none' : '' ?>">
                        <div class="form-group">
                            <label for="table_number">Table Number</label>
                            <input type="text" id="table_number" name="table_number"
                                   class="form-control <?= isset($errors['table_number']) ? 'input-error' : '' ?>"
                                   value="<?= e($tableNumber) ?>"
                                   placeholder="e.g. 5">
                            <?php if (isset($errors['table_number'])): ?>
                                <span class="field-error"><?= e($errors['table_number']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Takeaway fields -->
                    <div id="takeawayFields" style="<?= $orderType !== 'takeaway' ? 'display:none' : '' ?>">
                        <div class="form-group">
                            <label for="customer_name">Your Name</label>
                            <input type="text" id="customer_name" name="customer_name"
                                   class="form-control <?= isset($errors['customer_name']) ? 'input-error' : '' ?>"
                                   value="<?= e($custName) ?>"
                                   placeholder="Full name">
                            <?php if (isset($errors['customer_name'])): ?>
                                <span class="field-error"><?= e($errors['customer_name']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="customer_phone">Your Phone</label>
                            <input type="tel" id="customer_phone" name="customer_phone"
                                   class="form-control <?= isset($errors['customer_phone']) ? 'input-error' : '' ?>"
                                   value="<?= e($custPhone) ?>"
                                   placeholder="+1 555 000 0000">
                            <?php if (isset($errors['customer_phone'])): ?>
                                <span class="field-error"><?= e($errors['customer_phone']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Special instructions -->
                <div class="checkout-form-card">
                    <div class="checkout-section-title">Special Instructions</div>
                    <div class="form-group" style="margin-bottom:0;">
                        <textarea name="special_instructions" id="special_instructions"
                                  class="form-control"
                                  placeholder="Allergies, preferences, notes…"><?= e($instructions) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Order summary -->
            <div class="checkout-summary-card">
                <div class="checkout-section-title">Order Summary</div>
                <?php foreach ($cartItems as $ci):
                    $custData  = !empty($ci['customization_data']) ? json_decode($ci['customization_data'], true) : null;
                    $optionIds = ($custData && !empty($custData['option_ids'])) ? array_map('intval', $custData['option_ids']) : [];
                    $extra     = empty($optionIds) ? 0.0 : calculateCustomizationExtra($pdo, $ci['item_id'], $optionIds);
                    $unitPrice = (float)$ci['price'] + $extra;
                    $subTotal  = $unitPrice * (int)$ci['quantity'];
                    // Fetch option labels for display
                    $optLabels = [];
                    if (!empty($optionIds)) {
                        $phs2 = implode(',', array_fill(0, count($optionIds), '?'));
                        $ls   = $pdo->prepare(
                            "SELECT co.name, cg.name AS group_name, co.extra_price
                             FROM customization_options co
                             INNER JOIN customization_groups cg ON cg.id = co.group_id
                             WHERE co.id IN ($phs2)"
                        );
                        $ls->execute($optionIds);
                        $optLabels = $ls->fetchAll();
                    }
                ?>
                <div class="summary-row" style="flex-direction:column;align-items:flex-start;">
                    <div style="display:flex;justify-content:space-between;width:100%;">
                        <span><?= e($ci['food_name']) ?> × <?= (int)$ci['quantity'] ?></span>
                        <span>Birr <?= number_format($subTotal, 2) ?></span>
                    </div>
                    <?php if (!empty($optLabels)): ?>
                    <ul style="margin:.2rem 0 0 0;padding-left:0;list-style:none;" class="order-customizations">
                        <?php foreach ($optLabels as $ol): ?>
                        <li><?= e($ol['group_name']) ?>: <?= e($ol['name']) ?><?= (float)$ol['extra_price'] > 0 ? ' (+' . number_format((float)$ol['extra_price'], 2) . ' Birr)' : '' ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <div class="summary-total">
                    <span>Total</span>
                    <span>Birr <?= number_format($serverTotal, 2) ?></span>
                </div>
                <div style="margin-top:1.5rem;">
                    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
                        Place Order
                    </button>
                </div>
                <div style="margin-top:.6rem;">
                    <a href="/user/cart.php" class="btn btn-secondary" style="width:100%;justify-content:center;font-size:.82rem;">
                        ← Back to Cart
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function toggleOrderType(type) {
    document.getElementById('dineInFields').style.display   = type === 'dine_in'  ? '' : 'none';
    document.getElementById('takeawayFields').style.display = type === 'takeaway' ? '' : 'none';
}
// Init on load
(function() {
    var dine = document.getElementById('ot_dine');
    var take = document.getElementById('ot_take');
    if (dine && dine.checked) toggleOrderType('dine_in');
    if (take && take.checked) toggleOrderType('takeaway');
})();
</script>

<?php require_once __DIR__ . '/../customer/includes/footer.php'; ?>
</body>
</html>
