<?php
require_once __DIR__ . '/includes/config.php';
if (is_logged_in()) redirect(is_staff() ? 'staff/dashboard.php' : 'patient/dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (login(trim($_POST['email'] ?? ''), $_POST['password'] ?? '')) {
        redirect(is_staff() ? 'staff/dashboard.php' : 'patient/dashboard.php');
    }
    $error = 'Invalid email or password.';
}
$pageTitle = 'Login';
include __DIR__ . '/includes/header.php';
?>
<div class="card auth-box">
  <h1>Welcome back</h1>
  <p class="muted">Sign in to manage your appointments and queue.</p>
  <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= ui_icon('x') ?><div><?= e($error) ?></div></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-group"><label for="login-email">Email address</label><input id="login-email" type="email" name="email" required autofocus value="<?= e($_POST['email'] ?? '') ?>"></div>
    <div class="form-group"><label for="login-password">Password</label><input id="login-password" type="password" name="password" required></div>
    <button class="btn btn-primary btn-block">Sign in</button>
  </form>
  <p class="text-center mt-2 small">No account yet? <a href="<?= root_url('register.php') ?>">Register as a patient</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
