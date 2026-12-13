<?php
require_once __DIR__ . '/../includes/functions.php';
if (is_logged_in()) redirect('index.php');
$error = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? '')); $pw = $_POST['password'] ?? '';
    $s = $pdo->prepare('SELECT * FROM users WHERE email=?'); $s->execute([$email]);
    $u = $s->fetch();
    if (!$u || !password_verify($pw, $u['password'])) $error = 'Invalid email or password.';
    elseif (!$u['is_active']) $error = 'This account has been deactivated.';
    else {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$u['id']; $_SESSION['name'] = $u['name']; $_SESSION['role'] = $u['role'];
        log_action($pdo, $u['id'], 'login', $email);
        redirect($u['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
    }
}
$pageTitle = 'Login';
include __DIR__ . '/../includes/header.php';
?>
<div class="auth-box card">
  <h2>Welcome back</h2>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" data-validate novalidate>
    <?= csrf_field() ?>
    <label>Email<input type="email" name="email" value="<?= e($email) ?>" required></label>
    <label>Password<input type="password" name="password" required></label>
    <button class="btn btn-block" type="submit">Log in</button>
  </form>
  <p class="muted center">No account yet? <a href="register.php">Register</a></p>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
