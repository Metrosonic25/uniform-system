<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/site_settings.php';

session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username && $password) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // ✅ Use correct password column
        if ($user && !empty($user['password_hash']) && password_verify($password, $user['password_hash'])) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role']
            ];
            header("Location: /AAFC_Uniform_System_v6/public/dashboard.php");
            exit;
        } else {
            $error = "Invalid username or password";
        }
    } else {
        $error = "Please enter both username and password";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login — <?= htmlspecialchars($SITE_NAME ?? 'AAFC Uniform System') ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css">
<style>
body {
  display:flex;
  align-items:center;
  justify-content:center;
  height:100vh;
  background:var(--bg);
}
.login-box {
  width:360px;
  background:var(--card);
  border:1px solid var(--border);
  border-radius:12px;
  box-shadow:0 6px 20px rgba(0,0,0,0.1);
  padding:24px;
  text-align:center;
}
.login-box h2 {
  margin-bottom:18px;
  color:var(--nav);
}
.login-box input {
  width:100%;
  padding:10px;
  margin-top:8px;
  border-radius:8px;
  border:1px solid var(--border);
}
.login-box button {
  width:100%;
  background:var(--primary);
  border:none;
  color:#fff;
  padding:10px;
  margin-top:12px;
  border-radius:8px;
  cursor:pointer;
}
.login-box button:hover {
  background:#0b5ed7;
}
.error {
  background:#ffeaea;
  color:#b10000;
  border:1px solid #f0c4c4;
  border-radius:8px;
  padding:8px;
  margin-bottom:10px;
}
</style>
</head>
<body>
  <div class="login-box">
    <h2><?= htmlspecialchars($SITE_NAME ?? 'AAFC Uniform System') ?></h2>
    <?php if ($error): ?>
      <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="post">
      <label>Username</label>
      <input type="text" name="username" required>

      <label>Password</label>
      <input type="password" name="password" required>

      <button type="submit">Login</button>
    </form>
  </div>
</body>
</html>

