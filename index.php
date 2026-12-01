<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';
$count = (int)db()->query("SELECT COUNT(*) FROM photos WHERE approval_status='approved'")->fetchColumn();
page_header('Home', 'home');
?>
<section class="hero">
  <div class="hero-in">
    <span class="pill">Live event photo wall</span>
    <h1>Your memories deserve the <em>spotlight</em></h1>
    <p>Share your moments and watch them become part of our living photo wall.</p>
    <div class="actions">
      <a class="btn" href="upload.php">Upload your photos</a>
      <a class="btn ghost" href="display.php">View slideshow</a>
    </div>
    <div class="stat"><b><?= $count ?></b> photo<?= $count === 1 ? '' : 's' ?> on the wall right now</div>
  </div>
</section>

<section class="wrap">
  <h2 class="center">How it works</h2>
  <div class="steps">
    <div class="step"><span class="num">1</span><h3>Tell us your name</h3><p>No account or password. Just your name, and we remember this browser next time.</p></div>
    <div class="step"><span class="num">2</span><h3>Pick your photos</h3><p>Upload up to <?= (int)MAX_FILES ?> JPG, PNG or WEBP photos at once and confirm you're happy to share them.</p></div>
    <div class="step"><span class="num">3</span><h3>See them on the big screen</h3><p>Your photos join the slideshow within seconds, ready for everyone to enjoy.</p></div>
  </div>
</section>
<?php page_footer();
