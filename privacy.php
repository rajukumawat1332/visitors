<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';
page_header('Privacy', 'privacy');
?>
<main class="wrap narrow">
  <div class="card">
    <h2>Privacy policy</h2>
    <p>We store your name, your optional email address and the photos you upload.</p>
    <p>Photos are shown publicly on the event slideshow only after you give consent when uploading.
       Camera and location information (EXIF) is removed from every photo.</p>
    <p>Your browser is recognised by a random token kept in a cookie. Only a hash of that token is stored on our side.
       We never use face recognition, and your email is never shown publicly.</p>
    <p>To remove a photo, delete it from the Upload page or ask the event admin.</p>
  </div>
</main>
<?php page_footer();
