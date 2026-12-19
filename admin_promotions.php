<?php
date_default_timezone_set('Asia/Kuala_Lumpur');
require 'includes/db_connect.php'; require 'includes/auth.php'; requireAdminLogin();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) $error = 'Invalid security token.';
    else {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['promo_id'] ?? 0);
        try {
            if ($action === 'toggle' && $id > 0) {
                $stmt = $conn->prepare('UPDATE promotions SET is_active = 1 - is_active WHERE promo_id = ?');
                $stmt->bind_param('i', $id); if (!$stmt->execute()) throw new Exception('Could not update promotion.'); $stmt->close();
            } elseif ($action === 'save') {
                $title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
                $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
                $discount = is_string($_POST['discount'] ?? null) ? trim($_POST['discount']) : '';
                $start = is_string($_POST['start_date'] ?? null) ? trim($_POST['start_date']) : '';
                $end = is_string($_POST['end_date'] ?? null) ? trim($_POST['end_date']) : '';
                if ($title === '' || strlen($title) > 150 || strlen($description) > 5000 || strlen($discount) > 50) throw new Exception('Check the title, description and discount lengths.');
                foreach ([$start, $end] as $d) if ($d !== '') { $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $d); if (!$dt || $dt->format('Y-m-d') !== $d) throw new Exception('Please enter valid dates.'); }
                if ($start !== '' && $end !== '' && $start > $end) throw new Exception('End date must be on or after the start date.');
                $start = $start ?: null; $end = $end ?: null;
                $image = null;
                if ($id > 0) {
                    $stmt = $conn->prepare('SELECT image_url FROM promotions WHERE promo_id = ?'); $stmt->bind_param('i', $id); $stmt->execute(); $existing = $stmt->get_result()->fetch_assoc(); $stmt->close();
                    if (!$existing) throw new Exception('Promotion not found.');
                    $image = $existing['image_url'];
                }
                if (isset($_FILES['poster']) && $_FILES['poster']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $f = $_FILES['poster'];
                    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1024 * 1024 || $f['size'] < 1) throw new Exception('Upload a poster up to 5 MB.');
                    $info = @getimagesize($f['tmp_name']);
                    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
                    if (!$info || !isset($types[$info[2]])) throw new Exception('Poster must be a JPEG, PNG or WebP image.');
                    $dir = __DIR__ . '/images/promotion_uploads';
                    if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new Exception('Could not create poster folder.');
                    $name = bin2hex(random_bytes(16)) . '.' . $types[$info[2]];
                    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) throw new Exception('Could not save poster.');
                    $image = 'images/promotion_uploads/' . $name;
                }
                if (!$image) throw new Exception('Please upload a poster.');
                if ($id > 0) {
                    $stmt = $conn->prepare('UPDATE promotions SET title=?, description=?, image_url=?, start_date=?, end_date=?, discount=? WHERE promo_id=?');
                    $stmt->bind_param('ssssssi', $title, $description, $image, $start, $end, $discount, $id);
                } else {
                    $stmt = $conn->prepare('INSERT INTO promotions (title, description, image_url, start_date, end_date, discount, is_active) VALUES (?,?,?,?,?,?,1)');
                    $stmt->bind_param('ssssss', $title, $description, $image, $start, $end, $discount);
                }
                if (!$stmt->execute()) throw new Exception('Could not save promotion.'); $stmt->close();
            } else throw new Exception('Invalid action.');
            header('Location: admin_promotions.php?saved=1'); exit;
        } catch (Throwable $e) { $error = $e->getMessage(); }
    }
}
$edit = null; $editId = (int)($_GET['edit'] ?? 0);
if ($editId > 0) { $stmt = $conn->prepare('SELECT * FROM promotions WHERE promo_id=?'); $stmt->bind_param('i',$editId); $stmt->execute(); $edit=$stmt->get_result()->fetch_assoc(); $stmt->close(); }
$rows = $conn->query('SELECT * FROM promotions ORDER BY promo_id DESC');
$pageTitle = 'Manage Promotions'; $currentPage = 'admin'; include 'includes/header.php';
function ePromo($v) { return htmlspecialchars((string)$v, ENT_QUOTES); }
?>
<div class="page active"><section class="admin-section"><div class="admin-wrap">
  <a class="btn" href="admin_dashboard.php">Back to dashboard</a>
  <h1 class="section-title" style="margin:24px 0">Manage <em>Promotions</em></h1>
  <?php if ($error): ?><p class="admin-alert error"><?php echo ePromo($error); ?></p><?php endif; ?>
  <?php if (isset($_GET['saved'])): ?><p class="admin-alert success">Promotion saved.</p><?php endif; ?>
  <div style="padding:24px;background:var(--dark2);margin-bottom:30px;color:var(--text)">
    <h2><?php echo $edit ? 'Edit promotion' : 'Add promotion'; ?></h2>
    <p style="margin:12px 0">Dates are optional; leave expiry blank for no specified expiry. Promotional appointments do not earn loyalty points.</p>
    <form method="post" enctype="multipart/form-data" style="display:grid;gap:12px;max-width:650px">
      <?php echo csrfField(); ?><input type="hidden" name="action" value="save"><input type="hidden" name="promo_id" value="<?php echo (int)($edit['promo_id'] ?? 0); ?>">
      <label>Title <input name="title" maxlength="150" required value="<?php echo ePromo($edit['title'] ?? ''); ?>"></label>
      <label>Description <textarea name="description" maxlength="5000"><?php echo ePromo($edit['description'] ?? ''); ?></textarea></label>
      <label>Price or discount <input name="discount" maxlength="50" value="<?php echo ePromo($edit['discount'] ?? ''); ?>"></label>
      <label>Start date <input type="date" name="start_date" value="<?php echo ePromo($edit['start_date'] ?? ''); ?>"></label>
      <label>Expiry date <input type="date" name="end_date" value="<?php echo ePromo($edit['end_date'] ?? ''); ?>"></label>
      <label>Poster (JPEG, PNG or WebP; max 5 MB) <input type="file" name="poster" accept="image/jpeg,image/png,image/webp" <?php echo $edit ? '' : 'required'; ?>></label>
      <button class="btn btn-solid" type="submit">Save promotion</button><?php if ($edit): ?><a href="admin_promotions.php">Cancel editing</a><?php endif; ?>
    </form>
  </div>
  <?php while ($p = $rows->fetch_assoc()): ?>
    <div style="background:var(--dark2);padding:20px;margin-bottom:12px;color:var(--text);display:flex;gap:20px;align-items:center;flex-wrap:wrap">
      <img src="<?php echo ePromo($p['image_url'] ?? ''); ?>" alt="" style="width:85px;height:85px;object-fit:contain">
      <div style="flex:1"><strong><?php echo ePromo($p['title']); ?></strong><br><?php echo $p['is_active'] ? 'Enabled' : 'Disabled'; ?> · <?php echo ePromo($p['start_date'] ?: 'No start date'); ?> → <?php echo ePromo($p['end_date'] ?: 'No expiry'); ?></div>
      <a class="btn" href="admin_promotions.php?edit=<?php echo (int)$p['promo_id']; ?>">Edit</a>
      <form method="post"><?php echo csrfField(); ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="promo_id" value="<?php echo (int)$p['promo_id']; ?>"><button class="btn" type="submit"><?php echo $p['is_active'] ? 'Deactivate' : 'Activate'; ?></button></form>
    </div>
  <?php endwhile; ?>
</div></section></div><?php $conn->close(); include 'includes/footer.php'; ?>
