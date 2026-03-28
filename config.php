<?php
// config.php (v6)
define('DB_HOST', 'localhost');
define('DB_NAME', 'uniform_db_v6');
define('DB_USER', 'root');
define('DB_PASS', '');

// Default app values (used only if settings table empty)
define('DEFAULT_SITE_NAME', 'AAFC Uniform System');
define('DEFAULT_LOGO_PATH', '/AAFC_Uniform_System_v6/public/assets/aafc_logo.png');

// Base URL for this installation
define('BASE_URL', '/AAFC_Uniform_System_v6/public');

// Mail (from v5)
define('ADMIN_EMAIL', 'admin@example.com');
define('MAIL_ENABLED', false); // set true and configure SMTP/sendmail for production
?>
