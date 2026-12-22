<?php
/* Copy this file to includes/config.local.php and fill in your own details.
   config.local.php is private: it is NOT uploaded to GitHub (see .gitignore). Never share it. */
define('DB_HOST', 'your-db-host');
define('DB_NAME', 'your_db_name');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');

// Gmail that SENDS the login codes, and its 16-letter App Password (not your normal password).
define('MAIL_USER', 'your.sender@gmail.com');
define('MAIL_PASS', 'xxxx xxxx xxxx xxxx');

// Optional: your own Google sign-in Client ID (Google Cloud Console > Credentials).
// define('GOOGLE_CLIENT_ID', 'xxxx.apps.googleusercontent.com');
