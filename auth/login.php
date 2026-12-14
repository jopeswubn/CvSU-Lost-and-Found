<?php
require_once __DIR__ . '/../includes/functions.php';
if (is_logged_in()) redirect('index.php');
$error = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw = $_POST['password'] ?? '';
    $stmt = $conn->prepare('SELECT * FROM users WHERE email=?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$u || !password_verify($pw, $u['password_hash'])) $error = 'Invalid email or password.';
    else {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$u['user_id'];
        $_SESSION['name'] = $u['full_name'];
        $_SESSION['role'] = $u['role'];
        log_action($conn, $u['user_id'], 'login', $email);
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
