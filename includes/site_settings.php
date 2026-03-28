<?php
// includes/site_settings.php — loads site name & logo from DB settings (fallback to default)
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../config.php';
$SITE_NAME = DEFAULT_SITE_NAME;
$SITE_LOGO = DEFAULT_LOGO_PATH;
try{
  $rs = $pdo->query("SELECT site_name, logo_path FROM settings ORDER BY id DESC LIMIT 1")->fetch();
  if ($rs){
    if (!empty($rs['site_name'])) $SITE_NAME = $rs['site_name'];
    if (!empty($rs['logo_path']))  $SITE_LOGO = $rs['logo_path'];
  }
} catch (Exception $e) { /* ignore until table exists */ }
?>
