# MenuQR Customer-Side Review (Pass 2)

## Evidence Summary

Reviewed commit `248fac7` (HEAD → main). This is a re-review pass; prior commit `bc80060` was reviewed and
returned CHANGES_REQUESTED with one blocker (B1: CSRF missing on `user/cart_update.php` and
`user/favorites_toggle.php`). The fix commit modifies five files: `user/cart_update.php`,
`user/favorites_toggle.php`, `menu.php`, `user/cart.php`, and `user/favorites.php`.

---

## Prior Blocker Verification

### B1 — CSRF on `user/cart_update.php` and `user/favorites_toggle.php` (RESOLVED)

**`user/cart_update.php` (lines 42–50):** Performs an inline `hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])` check immediately after the session and method guards, before any DB write. Returns HTTP 403 JSON on failure for XHR, or `die()` for form POST. ✓

**`user/favorites_toggle.php` (lines 29–33):** Identical inline check with the same logic and 403 response. ✓

**Calling pages — CSRF token transmission:**
- `menu.php`: emits `var CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;` and passes `csrf_token=` in both `addToCart()` and `toggleFav()` fetch bodies. ✓
- `user/cart.php`: emits `var CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;` and passes `csrf_token=` in both `updateQty()` and `removeItem()` fetch bodies. ✓
- `user/favorites.php`: emits `var CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;` and passes `csrf_token=` in both `addToCart()` and `removeFav()` fetch bodies. ✓

`csrfToken()` and `verifyCsrf()` are defined in `config/auth.php` using `hash_equals` and `random_bytes(32)`. The inline checks in both handlers replicate the same `hash_equals` logic correctly.

---

## Security Requirements (unchanged from pass 1, all confirmed carried through)

| Requirement | Status |
|---|---|
| PDO prepared statements on all DB writes | ✓ |
| HTML output via `e()` / `htmlspecialchars` | ✓ |
| CSRF on all POST forms and POST endpoints | ✓ (B1 resolved) |
| Cart totals recalculated server-side at checkout | ✓ |
| Order items snapshot `unit_price` from DB | ✓ |
| Every `user/` page verifies `$_SESSION['user_id']` and scopes queries | ✓ |
| `migrate.php` absent from project root | ✓ (`Test-Path` → `False`) |
| No `admin/*` files modified | ✓ (not in diff) |

---

## File Checklist (20 expected)

All 20 deliverable files confirmed present (unchanged from pass 1 verification; none removed in the fix commit).

---

## Blockers

None.
