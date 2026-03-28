<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';   // ✅ this brings in set_flash()
require_login();
if (is_post()){
  $u=sanitize($_POST['username']??''); $p=$_POST['password']??''; $role=$_POST['role']==='admin'?'admin':'staff';
  $hash=password_hash($p,PASSWORD_DEFAULT);
  $pdo->prepare("INSERT INTO users (username,password_hash,role) VALUES (?,?,?)")->execute([$u,$hash,$role]);
  set_flash('User created'); redirect('users/list.php');
}
include __DIR__ . '/../_layout_header.php';
?>
<h1>Add User</h1>
<div class="card"><form method="post" class="row" style="max-width:520px;">
  <div><label>Username</label><input name="username" required></div>
  <div><label>Password</label><input type="password" name="password" required></div>
  <div><label>Role</label><select name="role"><option value="staff">Staff</option><option value="admin">Admin</option></select></div>
  <div style="grid-column:1/-1;margin-top:8px;"><button class="btn">Create</button></div>
</form></div>
<?php include __DIR__ . '/../_layout_footer.php'; ?>
