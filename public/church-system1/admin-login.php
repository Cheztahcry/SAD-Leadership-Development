<?php
require_once __DIR__ . '/includes/functions.php';

if (isset($_GET['logout'])) {
    unset($_SESSION['admin']);
    flash('ok', 'You have been signed out.');
    header('Location: admin-login.php');
    exit;
}
if (is_admin()) { header('Location: admin.php'); exit; }

// DEMO ONLY: no credentials are checked. Replace with password_verify() against a real admin table before going live.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    session_regenerate_id(true);
    $_SESSION['admin'] = true;
    header('Location: admin.php');
    exit;
}

$page_title = 'Admin Sign-In';
$active = '';
$subtitle = 'Authorized church administrators only';
include __DIR__ . '/includes/header.php';
?>
<div class="login-wrap">
  <div class="card login-card">
    <img src="assets/church-logo.png" alt="Church logo">
    <h2>Admin Login</h2>
    <form method="post" autocomplete="off">
      <div class="field"><label for="username">User name</label>
        <input type="text" id="username" name="username" placeholder="admin"></div>
      <div class="field"><label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="••••••••"></div>
      <button class="btn block" type="submit">Sign In</button>
      <p class="hint">Prototype mode: no credentials are required. Just press Sign In.</p>
    </form>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
