MEMORA - Visitor Photo Wall (PHP + MySQL, runs on WAMP)
========================================================

SETUP (2 minutes)
1. Start WAMP and wait until the tray icon is GREEN.
2. Copy the whole "memora" folder into  C:\wamp64\www\
3. Open  http://localhost/memora/
   The database and tables are created automatically on the first visit.

PAGES
  /memora/index.php     Home
  /memora/upload.php    Visitors enter their name and upload photos
  /memora/display.php   Slideshow for the TV/projector (click Fullscreen or press F)
  /memora/admin.php     Admin panel
  /memora/privacy.php   Privacy policy

ADMIN LOGIN (default)
  Username: admin     Password: admin123
  Change the password from the Admin page after logging in.

SETTINGS  (config.php)
  DB_USER / DB_PASS  -> WAMP default is root with an empty password.
  If your MySQL root has a password, put it in DB_PASS.
  Also: TIMEZONE, MAX_FILES, MAX_FILE_MB, first admin username/password.

SHOW THE SLIDESHOW ON ANOTHER DEVICE (TV / phones on same Wi-Fi)
  Use your PC's IP instead of localhost, e.g. http://192.168.1.20/memora/display.php
  (WAMP: Put Online, and allow Apache in Windows Firewall.)

TROUBLESHOOTING
  "Cannot connect to MySQL"  -> WAMP is not green, or wrong DB_PASS in config.php.
  Big photos fail            -> WAMP: left-click tray icon > PHP > php.ini, set
                                upload_max_filesize=12M, post_max_size=128M, then restart WAMP.
  Needs PHP 7.3 or newer     -> WAMP tray > PHP > Version.
  Optional: database/schema.sql can be imported in phpMyAdmin, but it is not required.

FEATURES
  - Visitors need no password; browser remembered via a secure cookie (hash only is stored)
  - Photos are checked by real image content, re-encoded (GPS/EXIF removed), renamed randomly
  - Upload consent is recorded; visitors can delete their own photos
  - Slideshow updates live (new photos appear within ~4 seconds), fade/zoom transitions
  - Admin: approve / hide / delete, search, filter, "require approval" mode, settings, password change
