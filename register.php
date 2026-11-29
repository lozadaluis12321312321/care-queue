<?php
require_once __DIR__ . '/includes/config.php';
if (is_logged_in()) redirect('patient/dashboard.php');
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['full_name'] ?? ''); $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? ''); $bd = $_POST['birthdate'] ?: null; $addr = trim($_POST['address'] ?? '');
    $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password_confirm'] ?? '';
    if ($name === '' || $email === '') $errors[] = 'Name and email are required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
    if (strlen($pw) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($pw !== $pw2) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        $q = db()->prepare('SELECT id FROM users WHERE email=?'); $q->execute([$email]);
        if ($q->fetch()) $errors[] = 'That email is already registered.';
    }
    if (!$errors) {
        db()->prepare('INSERT INTO users (role, full_name, email, phone, birthdate, address, password_hash) VALUES ("patient",?,?,?,?,?,?)')
            ->execute([$name, $email, $phone, $bd, $addr, password_hash($pw, PASSWORD_BCRYPT)]);
        $id = (int)db()->lastInsertId();
        notify($id, 'info', 'Welcome to CareQueue!', 'Your account has been created. You can now book appointments and join the queue online.');
        login($email, $pw);
        flash('success', 'Account created. Welcome to CareQueue!');
        redirect('patient/dashboard.php');
    }
}
$pageTitle = 'Register';
include __DIR__ . '/includes/header.php';
?>
<div class="card auth-box" style="max-width:560px">
  <h1>Create your patient account</h1>
  <p class="muted">Book appointments and monitor your queue from your phone.</p>
  <?php foreach ($errors as $er): ?><div class="alert alert-danger" role="alert"><?= ui_icon('x') ?><div><?= e($er) ?></div></div><?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="form-group"><label for="reg-name">Full name</label><input id="reg-name" name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>"></div>
    <div class="form-row">
      <div class="form-group"><label for="reg-email">Email address</label><input id="reg-email" type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
      <div class="form-group"><label for="reg-phone">Mobile number</label><input id="reg-phone" name="phone" placeholder="09XXXXXXXXX" value="<?= e($_POST['phone'] ?? '') ?>"><span class="form-hint">Used for queue updates</span></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="reg-bd">Birthdate</label><input id="reg-bd" type="date" name="birthdate" value="<?= e($_POST['birthdate'] ?? '') ?>"></div>
      <div class="form-group"><label for="reg-addr">Address</label><input id="reg-addr" name="address" value="<?= e($_POST['address'] ?? '') ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label for="reg-pw">Password</label><input id="reg-pw" type="password" name="password" required minlength="6"><span class="form-hint">At least 6 characters</span></div>
      <div class="form-group"><label for="reg-pw2">Confirm password</label><input id="reg-pw2" type="password" name="password_confirm" required></div>
    </div>
    <button class="btn btn-primary btn-block">Create account</button>
  </form>
  <p class="text-center mt-2 small">Already registered? <a href="<?= root_url('login.php') ?>">Login</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
