# MenuQR Customer-Side Review

## Evidence Summary

Reviewed commit `bc80060` (HEAD → main). Read the full diff for all 18 changed/added files, confirmed `config/auth.php` for helper definitions, checked for `migrate.php` existence, and confirmed no `admin/*` files appear in the diff.

---

## File Checklist (20 expected)

| File | Present |
|---|---|
| `assets/css/customer.css` | ✓ |
| `customer/includes/header.php` | ✓ |
| `customer/includes/footer.php` | ✓ |
| `index.php` | ✓ |
| `menu.php` | ✓ (rewrite) |
| `register.php` | ✓ (modified) |
| `about.php` | ✓ |
| `contact.php` | ✓ |
| `user/dashboard.php` | ✓ (rewrite) |
| `user/profile.php` | ✓ |
| `user/favorites.php` | ✓ |
| `user/favorites_toggle.php` | ✓ |
| `user/cart.php` | ✓ |
| `user/cart_update.php` | ✓ |
| `user/checkout.php` | ✓ |
| `user/order_confirmation.php` | ✓ |
| `user/orders.php` | ✓ |
| `user/order_track.php` | ✓ |

All 18 deliverable files are present. `migrate.php` does not exist in the project root (confirmed `Test-Path` returns `False`). No `admin/*` files appear in the diff.

---

## Security Requirements

### PDO prepared statements
All DB writes use `$pdo->prepare()`/`execute()`. The only interpolation in SQL is in `menu.php` where `"%$search%"` is used as the bound parameter *value* (not spliced into the SQL string itself); the query uses `?` placeholders. ✓

### HTML output escaping
All user-sourced values output to HTML use `e()` or `htmlspecialchars`. Two minor notes (not blockers):
- `order_track.php:123`, `order_confirmation.php:73`, `orders.php:78` output `$order['order_type']` unescaped, but this column is set only by application code to either `'dine_in'` or `'takeaway'` and contains no HTML-special characters.
- `checkout.php:141`: `$tableNumber = e($_GET['table'] ?? '')` double-escapes the GET value before it is output with another `e()` call at line 219. This causes `&` etc. to render as `&amp;amp;` in the input field (cosmetic). Not a security issue.

### CSRF on all POST forms
`checkout.php` and `profile.php`: CSRF token generated and verified with `verifyCsrf()`. ✓  
`register.php`: contains `csrf_token` hidden field and `verifyCsrf()` guard. ✓

**BLOCKER — `user/cart_update.php` and `user/favorites_toggle.php` have no CSRF protection.** Both are state-changing POST endpoints (they write to `cart_items` and `favorites`). The `HTTP_X_REQUESTED_WITH: XMLHttpRequest` check on `cart_update.php` is not an effective CSRF defence: a cross-site HTML form can include that header, and `fetch()` with `mode: 'no-cors'` from an attacker page can POST `application/x-www-form-urlencoded` without it. `favorites_toggle.php` has no such check at all.

### Server-side cart totals at checkout
`checkout.php` calls `fetchCart($pdo, $userId)` to re-query prices from DB on the POST path before computing `$serverTotal` and before the INSERT. The total written to the `orders` row and the `unit_price` written to each `order_items` row both come from the DB query. ✓

### Order items snapshot unit_price from DB
`checkout.php:111–119`: `unit_price` and `subtotal` inserted into `order_items` from `$ci['price']` (fetched from `menu_items` via prepared statement). ✓

### Every user/ page verifies `$_SESSION['user_id']` and scopes queries
All eight `user/` pages check `empty($_SESSION['user_id'])` at the top and cast to `(int)$_SESSION['user_id']`. All queries against `orders`, `cart_items`, `favorites`, and `users` include `WHERE user_id = ?` or `WHERE id = ? AND user_id = ?`. ✓

### migrate.php must not exist in project root
`Test-Path "migrate.php"` → `False`. ✓

---

## Blockers

### B1 — CSRF missing on `user/cart_update.php` and `user/favorites_toggle.php`

**Files:** `user/cart_update.php` (all 100 lines), `user/favorites_toggle.php` (all 60 lines)  
**Evidence:** `Select-String -Pattern "verifyCsrf|csrf"` returns no matches in either file.  
**Consequence:** A logged-in customer visiting an attacker-controlled page can have items silently added to or removed from their cart (and favorites toggled) without their knowledge via a cross-site POST. The task requirement "CSRF protection on all POST forms" is unmet.  
**Correction:** Generate `csrfToken()` in the pages that call these endpoints (it is already generated in `checkout.php` and `profile.php` for the same session) and include `csrf_token` as a POST body parameter in each `fetch()` call. Add `verifyCsrf()` at the top of both handlers after the session/method checks.
