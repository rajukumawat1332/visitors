<?php
require_once __DIR__ . '/includes/app.php';
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Slideshow · <?= e(SITE_NAME) ?></title><link rel="stylesheet" href="assets/style.css"></head>
<body class="tvpage">
  <div id="stage" class="stage"></div>
  <div id="empty" class="empty"><h1>Waiting for the first photo</h1><p>Open the upload page to share yours.</p></div>
  <div class="tvbar" id="bar">
    <a href="index.php">&larr; Back</a>
    <span><button type="button" id="prev">&#10094;</button><button type="button" id="next">&#10095;</button><button type="button" id="fs">Fullscreen</button></span>
  </div>
  <script src="assets/slideshow.js"></script>
</body></html>
