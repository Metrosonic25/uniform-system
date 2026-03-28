<?php
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_admin();
require_once __DIR__ . '/../../includes/site_settings.php';
$cur_name = $SITE_NAME; $cur_logo = $SITE_LOGO; $msg='';
if (is_post()){
  if (isset($_POST['reset_defaults'])){
    $pdo->exec("INSERT INTO settings (site_name, logo_path, updated_at) VALUES ('AAFC Uniform System', '".addslashes(DEFAULT_LOGO_PATH)."', NOW())");
    set_flash('System settings restored to default'); redirect('settings/system.php');
  }
  $name = sanitize($_POST['site_name'] ?? $cur_name);
  $logo_rel = $cur_logo;
  if (!empty($_FILES['logo']['name'])){
    $dir = dirname(__DIR__,2) . '/uploads/logo'; if (!is_dir($dir)) @mkdir($dir,0777,true);
    $fn = time().'_'.preg_replace('/[^a-zA-Z0-9._-]/','_', $_FILES['logo']['name']);
    $target = $dir . '/' . $fn;
    if (move_uploaded_file($_FILES['logo']['tmp_name'],$target)){
      $logo_rel = '/AAFC_Uniform_System_v6/uploads/logo/'.$fn;
    }
  }
  $stmt=$pdo->prepare("INSERT INTO settings (site_name, logo_path, updated_at) VALUES (?,?,NOW())");
  $stmt->execute([$name,$logo_rel]);
  set_flash('Settings saved'); redirect('settings/system.php');
}
include __DIR__ . '/../_layout_header.php';
?>
<h1>System Settings</h1>
<div class="card">
  <form method="post" enctype="multipart/form-data" class="row" style="max-width:680px;">
    <div style="grid-column:1/-1"><label>Site Name</label><input name="site_name" value="<?= h($cur_name) ?>" required></div>
    <div><label>Upload Logo</label><input type="file" name="logo" accept="image/*"></div>
    <div style="grid-column:1/-1"><button class="btn">Save</button></div>
  </form>
  <div style="margin-top:10px;">
    <form method="post">
      <input type="hidden" name="reset_defaults" value="1">
      <button class="btn warn" onclick="return confirm('Reset to AAFC defaults?')">Reset to AAFC Defaults</button>
    </form>
  </div>
</div>
<?php include __DIR__ . '/../_layout_footer.php'; ?>
