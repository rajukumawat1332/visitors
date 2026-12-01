<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'login') {
        $now = time();
        if (!empty($_SESSION['lock_until']) && $_SESSION['lock_until'] > $now) {
            flash('err', 'Too many attempts. Please wait a minute and try again.');
            redirect('admin.php');
        }
        $st = db()->prepare('SELECT id, password_hash FROM admins WHERE username=?');
        $st->execute([trim(isset($_POST['username']) ? $_POST['username'] : '')]);
        $a = $st->fetch();
        if ($a && password_verify((string)(isset($_POST['password']) ? $_POST['password'] : ''), $a['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$a['id'];
            $_SESSION['fails'] = 0;
            redirect('admin.php');
        }
        $_SESSION['fails'] = (isset($_SESSION['fails']) ? $_SESSION['fails'] : 0) + 1;
        if ($_SESSION['fails'] >= 5) { $_SESSION['lock_until'] = $now + 60; $_SESSION['fails'] = 0; }
        flash('err', 'Invalid username or password.');
        redirect('admin.php');
    }

    if (!is_admin()) { redirect('admin.php'); }

    if ($action === 'logout') {
        unset($_SESSION['admin_id']);
        flash('ok', 'Logged out.');
        redirect('admin.php');
    }
    if ($action === 'approve' || $action === 'hide') {
        db()->prepare('UPDATE photos SET approval_status=? WHERE id=?')
            ->execute([$action === 'approve' ? 'approved' : 'hidden', (int)$_POST['id']]);
    }
    if ($action === 'approve_all') {
        $n = db()->exec("UPDATE photos SET approval_status='approved' WHERE approval_status='pending'");
        flash('ok', $n . ' pending photo(s) approved.');
    }
    if ($action === 'delete') {
        delete_photo((int)$_POST['id']);
        flash('ok', 'Photo deleted.');
    }
    if ($action === 'settings') {
        $d = min(120, max(2, (int)(isset($_POST['photo_duration']) ? $_POST['photo_duration'] : 8)));
        $t = (isset($_POST['transition_type']) && $_POST['transition_type'] === 'zoom') ? 'zoom' : 'fade';
        db()->prepare('UPDATE slideshow_settings SET photo_duration=?, transition_type=?, autoplay=?, require_approval=? WHERE id=1')
            ->execute([$d, $t, empty($_POST['autoplay']) ? 0 : 1, empty($_POST['require_approval']) ? 0 : 1]);
        flash('ok', 'Settings saved.');
    }
    if ($action === 'password') {
        $new = (string)(isset($_POST['new_password']) ? $_POST['new_password'] : '');
        if (strlen($new) < 6) {
            flash('err', 'Password must be at least 6 characters.');
        } elseif ($new !== (string)$_POST['confirm_password']) {
            flash('err', 'The two passwords do not match.');
        } else {
            db()->prepare('UPDATE admins SET password_hash=? WHERE id=?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['admin_id']]);
            flash('ok', 'Password changed.');
        }
    }
    $back = 'admin.php';
    if (!empty($_POST['return'])) { $back .= '?' . http_build_query(['status' => isset($_POST['rs']) ? $_POST['rs'] : '', 'q' => isset($_POST['rq']) ? $_POST['rq'] : '']); }
    redirect($back);
}

if (!is_admin()) {
    page_header('Admin login', 'admin');
    ?>
    <main class="wrap narrow">
      <form class="card" method="post" action="admin.php" autocomplete="off">
        <?= csrf_field() ?><input type="hidden" name="action" value="login">
        <h2>Admin login</h2>
        <label class="lbl" for="u">Username</label><input id="u" name="username" type="text" required autofocus>
        <label class="lbl" for="p">Password</label><input id="p" name="password" type="password" required>
        <button class="btn" type="submit">Log in</button>
      </form>
    </main>
    <?php
    page_footer();
    exit;
}

/* ---------- dashboard data ---------- */
$one = function ($sql) { return (int)db()->query($sql)->fetchColumn(); };
$stats = [
    'Visitors' => $one('SELECT COUNT(*) FROM visitors'),
    'Photos' => $one('SELECT COUNT(*) FROM photos'),
    'Approved' => $one("SELECT COUNT(*) FROM photos WHERE approval_status='approved'"),
    'Pending' => $one("SELECT COUNT(*) FROM photos WHERE approval_status='pending'"),
    'Hidden' => $one("SELECT COUNT(*) FROM photos WHERE approval_status='hidden'"),
];
$cfg = settings();
$q = trim(isset($_GET['q']) ? $_GET['q'] : '');
$status = isset($_GET['status']) ? $_GET['status'] : '';
if (!in_array($status, ['pending', 'approved', 'hidden'], true)) { $status = ''; }

$sql = 'SELECT p.id, p.stored_filename, p.approval_status, p.uploaded_at, v.full_name
        FROM photos p JOIN visitors v ON v.id=p.visitor_id WHERE v.full_name LIKE ?';
$args = ['%' . $q . '%'];
if ($status !== '') { $sql .= ' AND p.approval_status=?'; $args[] = $status; }
$sql .= ' ORDER BY p.id DESC LIMIT 120';
$st = db()->prepare($sql); $st->execute($args);
$photos = $st->fetchAll();

$vs = db()->prepare('SELECT v.id, v.full_name, v.created_at, COUNT(p.id) AS photos
                     FROM visitors v LEFT JOIN photos p ON p.visitor_id=v.id
                     WHERE v.full_name LIKE ? GROUP BY v.id, v.full_name, v.created_at ORDER BY v.id DESC LIMIT 100');
$vs->execute(['%' . $q . '%']);
$visitors = $vs->fetchAll();

page_header('Admin', 'admin');
$hidden = csrf_field() . '<input type="hidden" name="return" value="1"><input type="hidden" name="rs" value="' . e($status) . '"><input type="hidden" name="rq" value="' . e($q) . '">';
?>
<main class="wrap">
  <div class="row between">
    <h2>Dashboard</h2>
    <form method="post" action="admin.php"><?= csrf_field() ?><input type="hidden" name="action" value="logout"><button class="btn sm ghost" type="submit">Log out</button></form>
  </div>

  <div class="stats">
    <?php foreach ($stats as $label => $n): ?><div class="statbox"><b><?= $n ?></b><span><?= e($label) ?></span></div><?php endforeach; ?>
  </div>

  <div class="two">
    <form class="card" method="post" action="admin.php">
      <?= csrf_field() ?><input type="hidden" name="action" value="settings">
      <h3>Slideshow settings</h3>
      <label class="lbl" for="pd">Seconds per photo (2&ndash;120)</label>
      <input id="pd" type="number" name="photo_duration" min="2" max="120" value="<?= (int)$cfg['photo_duration'] ?>">
      <label class="lbl" for="tt">Transition</label>
      <select id="tt" name="transition_type">
        <option value="fade"<?= $cfg['transition_type'] === 'fade' ? ' selected' : '' ?>>Fade</option>
        <option value="zoom"<?= $cfg['transition_type'] === 'zoom' ? ' selected' : '' ?>>Zoom</option>
      </select>
      <label class="check"><input type="checkbox" name="autoplay" value="1"<?= $cfg['autoplay'] ? ' checked' : '' ?>><span>Autoplay</span></label>
      <label class="check"><input type="checkbox" name="require_approval" value="1"<?= $cfg['require_approval'] ? ' checked' : '' ?>><span>Require approval for new photos</span></label>
      <button class="btn" type="submit">Save settings</button>
    </form>

    <form class="card" method="post" action="admin.php" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <h3>Change admin password</h3>
      <label class="lbl" for="np">New password</label><input id="np" type="password" name="new_password" minlength="6" required>
      <label class="lbl" for="cp">Confirm password</label><input id="cp" type="password" name="confirm_password" minlength="6" required>
      <button class="btn" type="submit">Change password</button>
    </form>
  </div>

  <div class="card">
    <div class="row between">
      <h3>Photos</h3>
      <?php if ($stats['Pending'] > 0): ?>
        <form method="post" action="admin.php"><?= csrf_field() ?><input type="hidden" name="action" value="approve_all"><button class="btn sm" type="submit">Approve all pending (<?= $stats['Pending'] ?>)</button></form>
      <?php endif; ?>
    </div>
    <form class="filters" method="get" action="admin.php">
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search by visitor name">
      <select name="status">
        <option value="">All statuses</option>
        <?php foreach (['pending', 'approved', 'hidden'] as $s): ?>
          <option value="<?= $s ?>"<?= $status === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn sm" type="submit">Filter</button>
    </form>

    <?php if (!$photos): ?><p class="muted">No photos found.</p><?php endif; ?>
    <div class="grid big">
      <?php foreach ($photos as $p): ?>
        <div class="tile">
          <img src="<?= e(photo_url($p['stored_filename'])) ?>" alt="Photo by <?= e($p['full_name']) ?>" loading="lazy">
          <span class="badge <?= e($p['approval_status']) ?>"><?= e($p['approval_status']) ?></span>
          <small><?= e($p['full_name']) ?></small>
          <div class="acts">
            <form method="post" action="admin.php"><?= $hidden ?><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn sm" title="Approve" type="submit"><?= icon('check') ?></button></form>
            <form method="post" action="admin.php"><?= $hidden ?><input type="hidden" name="action" value="hide"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn sm ghost" title="Hide" type="submit"><?= icon('eyeoff') ?></button></form>
            <form method="post" action="admin.php" onsubmit="return confirm('Delete this photo permanently?');"><?= $hidden ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn sm danger" title="Delete" type="submit"><?= icon('trash') ?></button></form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <h3>Visitors</h3>
    <?php if (!$visitors): ?><p class="muted">No visitors yet.</p><?php else: ?>
    <div class="tablewrap"><table>
      <tr><th>Name</th><th>Photos</th><th>Joined</th></tr>
      <?php foreach ($visitors as $v): ?>
        <tr><td><?= e($v['full_name']) ?></td><td><?= (int)$v['photos'] ?></td><td><?= e(date('d M Y, H:i', strtotime($v['created_at']))) ?></td></tr>
      <?php endforeach; ?>
    </table></div>
    <?php endif; ?>
  </div>
</main>
<?php page_footer();
