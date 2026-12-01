<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

/* A POST bigger than PHP's post_max_size arrives completely empty. Detect it and explain. */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && (int)(isset($_SERVER['CONTENT_LENGTH']) ? $_SERVER['CONTENT_LENGTH'] : 0) > 0) {
    flash('err', 'Those photos are too large to send in one go. Try fewer photos at a time (server limit: ' . e(ini_get('post_max_size')) . ' per upload).');
    redirect('upload.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'register') {
        $name = trim(isset($_POST['full_name']) ? $_POST['full_name'] : '');
        $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
        $len = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
        if ($len < 2 || $len > 120) {
            flash('err', 'Please enter your full name (2 to 120 characters).');
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('err', 'That email address does not look right.');
        } else {
            $tok = bin2hex(random_bytes(32));
            $st = db()->prepare('INSERT INTO visitors(full_name,email,visitor_token_hash) VALUES(?,?,?)');
            $st->execute([$name, $email === '' ? null : $email, hash('sha256', $tok)]);
            setcookie('vt', $tok, ['expires' => time() + 365 * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
            flash('ok', 'Welcome, ' . $name . '! You can upload your photos now.');
        }
        redirect('upload.php');
    }

    if ($action === 'switch') {
        setcookie('vt', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        flash('ok', 'Done. The next person can enter their name.');
        redirect('upload.php');
    }

    $me = current_visitor();
    if (!$me) { flash('err', 'Please enter your name first.'); redirect('upload.php'); }

    if ($action === 'delete') {
        delete_photo((int)(isset($_POST['id']) ? $_POST['id'] : 0), (int)$me['id']);
        flash('ok', 'Photo deleted.');
        redirect('upload.php');
    }

    if ($action === 'upload') {
        if (empty($_POST['consent'])) { flash('err', 'Please tick the consent box before uploading.'); redirect('upload.php'); }

        $files = [];
        if (!empty($_FILES['photos']['name']) && is_array($_FILES['photos']['name'])) {
            foreach ($_FILES['photos']['name'] as $i => $n) {
                if ($_FILES['photos']['error'][$i] === UPLOAD_ERR_NO_FILE) { continue; }
                $files[] = ['name' => $n, 'tmp' => $_FILES['photos']['tmp_name'][$i],
                            'err' => $_FILES['photos']['error'][$i], 'size' => $_FILES['photos']['size'][$i]];
            }
        }
        if (!$files) { flash('err', 'Please choose at least one photo.'); redirect('upload.php'); }
        if (count($files) > MAX_FILES) {
            flash('err', 'You can upload up to ' . MAX_FILES . ' photos at a time.');
            redirect('upload.php');
        }

        $set = settings();
        $status = $set['require_approval'] ? 'pending' : 'approved';
        $ip = isset($_SERVER['REMOTE_ADDR']) ? substr($_SERVER['REMOTE_ADDR'], 0, 45) : null;
        db()->prepare('INSERT INTO consents(visitor_id,consent_text_version,consent_status,ip_address) VALUES(?,?,1,?)')
            ->execute([$me['id'], 'v1', $ip]);
        $consentId = (int)db()->lastInsertId();

        $ok = 0; $errors = []; $limit = upload_limit_bytes();
        foreach ($files as $f) {
            $label = basename($f['name']);
            try {
                if ($f['err'] === UPLOAD_ERR_INI_SIZE || $f['err'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > $limit) {
                    throw new RuntimeException('File is larger than ' . round($limit / 1048576) . ' MB.');
                }
                if ($f['err'] !== UPLOAD_ERR_OK) { throw new RuntimeException('Upload failed (error ' . (int)$f['err'] . ').'); }
                $r = save_uploaded_image($f['tmp']);
                try {
                    db()->prepare('INSERT INTO photos(visitor_id,consent_id,original_filename,stored_filename,mime_type,file_size,width,height,approval_status) VALUES(?,?,?,?,?,?,?,?,?)')
                        ->execute([$me['id'], $consentId, substr($label, 0, 255), $r['stored'], $r['mime'], $r['size'], $r['w'], $r['h'], $status]);
                } catch (Exception $ex) {
                    @unlink(UPLOAD_DIR . '/' . $r['stored']);
                    throw new RuntimeException('Could not save the photo record.');
                }
                $ok++;
            } catch (RuntimeException $ex) {
                $errors[] = $label . ': ' . $ex->getMessage();
            }
        }
        if ($ok) {
            flash('ok', $ok . ' photo' . ($ok === 1 ? '' : 's') . ' uploaded. ' .
                ($status === 'pending' ? 'They will appear on the slideshow after approval.' : 'They are on the slideshow now!'));
        }
        if ($errors) { flash('err', implode('  |  ', $errors)); }
        redirect('upload.php');
    }
    redirect('upload.php');
}

$me = current_visitor();
$mine = [];
if ($me) {
    $st = db()->prepare('SELECT id, stored_filename, approval_status FROM photos WHERE visitor_id=? ORDER BY id DESC');
    $st->execute([$me['id']]);
    $mine = $st->fetchAll();
}
$limitMb = max(1, (int)round(upload_limit_bytes() / 1048576));

page_header('Upload', 'upload');
?>
<main class="wrap narrow">
<?php if (!$me): ?>
  <form class="card" method="post" action="upload.php" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="action" value="register">
    <h2>Tell us your name</h2>
    <p class="muted">We'll remember this browser so you don't have to enter it again.</p>
    <label class="lbl" for="full_name">Full name</label>
    <input id="full_name" name="full_name" type="text" maxlength="120" required placeholder="e.g. Priya Sharma">
    <label class="lbl" for="email">Email <span class="muted">(optional, never shown publicly)</span></label>
    <input id="email" name="email" type="email" maxlength="190" placeholder="you@example.com">
    <button class="btn" type="submit">Continue</button>
  </form>
<?php else: ?>
  <form class="card" id="upform" method="post" action="upload.php" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="action" value="upload">
    <h2>Welcome, <?= e($me['full_name']) ?></h2>
    <label class="drop" for="photos" id="drop">
      <?= icon('upload') ?> <span>Choose up to <?= (int)MAX_FILES ?> photos</span>
      <small>JPG, PNG or WEBP &middot; up to <?= $limitMb ?> MB each</small>
      <input id="photos" name="photos[]" type="file" multiple accept="image/jpeg,image/png,image/webp"
             data-max="<?= (int)MAX_FILES ?>" data-bytes="<?= (int)upload_limit_bytes() ?>">
    </label>
    <div class="grid" id="preview"></div>
    <p class="note" id="note"></p>
    <label class="check"><input type="checkbox" name="consent" id="consent" value="1">
      <span>I confirm that I have permission to upload these photographs and agree that they may be displayed publicly on the event slideshow.</span></label>
    <button class="btn" id="send" type="submit" disabled>Upload photos</button>
  </form>

  <?php if ($mine): ?>
  <div class="card">
    <h3>Your photos</h3>
    <div class="grid">
      <?php foreach ($mine as $p): ?>
        <div class="tile">
          <img src="<?= e(photo_url($p['stored_filename'])) ?>" alt="Your uploaded photo" loading="lazy">
          <span class="badge <?= e($p['approval_status']) ?>"><?= e($p['approval_status']) ?></span>
          <form method="post" action="upload.php" onsubmit="return confirm('Delete this photo?');">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <button class="btn sm ghost" type="submit"><?= icon('trash') ?> Delete</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <form method="post" action="upload.php" class="center">
    <?= csrf_field() ?><input type="hidden" name="action" value="switch">
    <button class="link" type="submit">Not <?= e($me['full_name']) ?>? Switch person</button>
  </form>
<?php endif; ?>
</main>
<script src="assets/upload.js"></script>
<?php page_footer();
