<?php
/*
 * Who may open /admin/banners.php.
 *
 * STEP 1: copy the login check from the top of public/admin/index.php to the marked place below.
 *         It is usually a require_once line plus something like require_admin();
 *         If a copied path uses __DIR__, change __DIR__ to $adminDir.
 * STEP 2: change false to true.
 *
 * Until both are done the page stays locked, so nobody can change banners without logging in.
 */
$adminDir = __DIR__ . '/../../public/admin';
$adminCheckAdded = false;

// ---- paste the login check here ----


// ------------------------------------

if ($adminCheckAdded !== true) {
    http_response_code(403);
    exit('Banner manager is locked. Connect your admin login in app/core/banner_guard.php (2 small steps, explained in that file).');
}
