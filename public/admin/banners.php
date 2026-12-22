<?php
// Admin: add, edit, reorder, hide and delete homepage banners.
require_once __DIR__ . '/../../app/core/banner_guard.php';   // admin login check, must stay first
require_once __DIR__ . '/../../app/core/banners.php';
session_boot();
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');

$pdo = db();
$error = '';
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT) ?: null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
    try {
        // When a form is bigger than post_max_size PHP drops everything, including the security token.
        if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) throw new RuntimeException('Those images are too large together. The limit is ' . banner_limit_label() . ' per image.');
        if (!csrf_check(is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : null)) throw new RuntimeException('Your session expired. Please try again.');
        if (!$pdo) throw new RuntimeException('The database is not connected, so nothing was saved.');
        $done = '';
        if ($action === 'save') { banner_save($pdo, $id, $_POST, $_FILES); $done = $id ? 'Banner updated.' : 'Banner added.'; }
        elseif ($id && $action === 'toggle') { banner_toggle($pdo, $id); $done = 'Visibility changed.'; }
        elseif ($id && $action === 'delete') { banner_delete($pdo, $id); $done = 'Banner deleted.'; }
        elseif ($id && ($action === 'up' || $action === 'down')) { banner_move($pdo, $id, $action === 'up' ? -1 : 1); $done = 'Order updated.'; }
        else throw new RuntimeException('Unknown action.');
        $_SESSION['banner_flash'] = $done;
        header('Location: /admin/banners.php', true, 303);
        exit;
    } catch (RuntimeException $ex) {
        $error = $ex instanceof PDOException ? 'The database could not save that. Please try again.' : $ex->getMessage();
        if ($ex instanceof PDOException) error_log($ex->getMessage());
        if ($action === 'save') $editId = $id;
    }
}
$flash = $_SESSION['banner_flash'] ?? ''; unset($_SESSION['banner_flash']);

$banners = []; $edit = null;
if ($pdo) {
    try { $banners = banners_all($pdo); $edit = $editId ? banner_find($pdo, $editId) : null; }
    catch (Throwable $ex) { $error = 'The banners table is missing. Import database/schema.sql.'; }
}
$failed = $error !== '' && ($_POST['action'] ?? '') === 'save';
$val = fn(string $k) => $failed && is_string($_POST[$k] ?? '') ? ($_POST[$k] ?? '') : ($edit[$k] ?? '');
$isOn = $failed ? !empty($_POST['is_active']) : (bool)($edit['is_active'] ?? 1);
$editMobile = $edit ? banner_mobile_image($edit['image']) : null;
$token = csrf_token();
$btn = function (array $b, string $action, string $label, string $aria, string $cls = '', bool $off = false) use ($token) { ?>
  <form method="post" action="/admin/banners.php" <?= $action === 'delete' ? 'data-confirm="Delete this banner? This cannot be undone."' : '' ?>>
    <input type="hidden" name="csrf" value="<?= e($token) ?>"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
    <button name="action" value="<?= $action ?>" class="btn <?= $cls ?>" aria-label="<?= e($aria . ': ' . $b['title']) ?>" <?= $off ? 'disabled' : '' ?>><?= $label ?></button></form>
<?php };
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Homepage banners | Mann Traders Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600&family=Commissioner:wght@400;600&display=swap" rel="stylesheet">
  <link href="/assets/css/admin-banners.css" rel="stylesheet">
</head>
<body>
<header class="top"><a href="/admin/index.php">← Dashboard</a><a href="/" target="_blank" rel="noopener">View homepage</a></header>
<main>
  <h1>Homepage banners</h1>
  <p class="lead">Banners slide in this order on the homepage. Hidden banners stay here but customers don't see them.</p>
  <?php if (!$pdo): ?><p class="msg bad" role="alert">The database is not connected, so banners can't be saved. Check DB_USER and DB_PASS in .env.</p><?php endif; ?>
  <?php if ($error): ?><p class="msg bad" role="alert"><?= e($error) ?><?= $failed && !empty($_FILES) ? ' Any image you chose needs to be selected again.' : '' ?></p><?php endif; ?>
  <?php if ($flash): ?><p class="msg good" role="status"><?= e($flash) ?></p><?php endif; ?>

  <div class="cols">
    <section aria-labelledby="list-h">
      <h2 id="list-h">Your banners</h2>
      <?php if (!$banners): ?><p class="empty">No banners yet. The homepage shows the built-in Shaadi Season banner until you add your first one.</p><?php endif; ?>
      <ol class="list">
        <?php foreach ($banners as $i => $b): $on = (int)$b['is_active'] === 1; $m = banner_mobile_image($b['image']); ?>
          <li class="<?= $on ? '' : 'off' ?><?= $edit && $edit['id'] === $b['id'] ? ' current' : '' ?>">
            <img src="<?= e(asset($b['image'])) ?>" alt="" loading="lazy">
            <div class="row">
              <div class="info"><strong><?= e($b['title']) ?></strong>
                <span><?= $b['link_url'] ? 'Opens ' . e($b['link_url']) : 'No link' ?></span>
                <span><?= $on ? 'Visible' : 'Hidden' ?> · <?= $m ? 'Has phone image' : 'No phone image' ?></span></div>
              <div class="acts">
                <?php $btn($b, 'up', '↑', 'Move earlier', 'sq', $i === 0); $btn($b, 'down', '↓', 'Move later', 'sq', $i === count($banners) - 1); ?>
                <?php $btn($b, 'toggle', $on ? 'Hide' : 'Show', $on ? 'Hide' : 'Show'); ?>
                <a class="btn" href="/admin/banners.php?edit=<?= (int)$b['id'] ?>#form" aria-label="Edit: <?= e($b['title']) ?>">Edit</a>
                <?php $btn($b, 'delete', 'Delete', 'Delete', 'danger'); ?>
              </div>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>

    <section id="form" aria-labelledby="form-h" class="card">
      <h2 id="form-h"><?= $edit ? 'Edit banner' : 'Add a banner' ?></h2>
      <form method="post" action="/admin/banners.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= e($token) ?>"><input type="hidden" name="action" value="save">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
        <label for="image">Desktop image</label>
        <img class="prev" data-prev="image" alt="" <?= $edit ? 'src="' . e(asset($edit['image'])) . '"' : 'hidden' ?>>
        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" data-ratio="3.413" aria-describedby="image-h" <?= $edit ? '' : 'required' ?>>
        <p class="hint" id="image-h">2000 × 586 px. JPG, PNG or WebP up to <?= banner_limit_label() ?>.<?= $edit ? ' Leave empty to keep the current one.' : '' ?></p>
        <p class="warn" data-warn="image" role="status" hidden>This image is a different shape, so its edges will be cropped.</p>

        <label for="image_mobile">Phone image (optional)</label>
        <img class="prev small" data-prev="image_mobile" alt="" <?= $editMobile ? 'src="' . e($editMobile) . '"' : 'hidden' ?>>
        <input type="file" id="image_mobile" name="image_mobile" accept="image/jpeg,image/png,image/webp" data-ratio="1.333" aria-describedby="mob-h">
        <p class="hint" id="mob-h">1200 × 900 px. Without it, text on a wide banner is very small on phones.</p>
        <p class="warn" data-warn="image_mobile" role="status" hidden>This image is a different shape, so its edges will be cropped.</p>
        <?php if ($editMobile): ?><label class="check"><input type="checkbox" name="remove_mobile" value="1"> Remove the phone image</label><?php endif; ?>

        <label for="title">Description</label>
        <input type="text" id="title" name="title" maxlength="150" required value="<?= e($val('title')) ?>" aria-describedby="title-h">
        <p class="hint" id="title-h">Say what the banner says. It is read aloud to blind customers and used by Google.</p>

        <label for="link_url">Link when clicked (optional)</label>
        <input type="text" id="link_url" name="link_url" maxlength="255" value="<?= e($val('link_url')) ?>" placeholder="/products.php?category=led-tvs">

        <label class="check"><input type="checkbox" name="is_active" value="1" <?= $isOn ? 'checked' : '' ?>> Show on homepage</label>
        <div class="end"><button class="btn primary" <?= $pdo ? '' : 'disabled' ?>><?= $edit ? 'Save changes' : 'Add banner' ?></button>
          <?php if ($edit): ?><a class="btn" href="/admin/banners.php">Cancel</a><?php endif; ?></div>
      </form>
    </section>
  </div>
</main>
<script>
document.querySelectorAll('input[type=file]').forEach(function (f) {
  f.addEventListener('change', function () {
    var img = document.querySelector('[data-prev="' + f.id + '"]'), warn = document.querySelector('[data-warn="' + f.id + '"]');
    warn.hidden = true; if (!f.files[0]) return;
    img.onload = function () { warn.hidden = Math.abs(img.naturalWidth / img.naturalHeight / f.dataset.ratio - 1) < 0.04; };
    img.src = URL.createObjectURL(f.files[0]); img.hidden = false;
  });
});
document.querySelectorAll('[data-confirm]').forEach(function (f) { f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); }); });
</script>
</body>
</html>
