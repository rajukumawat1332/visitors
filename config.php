<?php
/*
 * Memora settings. Defaults below work on a fresh WAMP install
 * (MySQL user "root" with an empty password).
 */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // WAMP default is empty
define('DB_NAME', 'memora');    // created automatically on first visit

// First admin account (created automatically the first time the site runs).
// Change the password later from the Admin page.
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'admin123');

define('SITE_NAME', 'Memora');
define('TIMEZONE', 'Asia/Kolkata');
define('MAX_FILE_MB', 10);      // per photo
define('MAX_FILES', 10);        // photos per upload
define('DEBUG', false);         // set true to see PHP errors while developing
