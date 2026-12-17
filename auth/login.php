<?php
require_once __DIR__ . '/../includes/functions.php';
if (is_logged_in()) redirect('index.php');
$errors = [];
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pw = $_POST['password'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
    if (!is_string($pw) || $pw === '') $errors['password'] = 'Enter your password.';

    if (!$errors) {
        $stmt = $conn->prepare('SELECT * FROM users WHERE email=?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $u = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$u || !password_verify($pw, $u['password_hash'])) {
            $errors['credentials'] = 'Email or password is incorrect.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$u['user_id'];
            $_SESSION['name'] = $u['full_name'];
            $_SESSION['role'] = $u['role'];
            log_action($conn, $u['user_id'], 'login', $email);
            redirect($u['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
        }
    }
}
$pageTitle = 'Login';
include __DIR__ . '/../includes/header.php';
?>
<div class="auth-box card">
  <h2>Log in to CvSU Lost and Found</h2>
  <form method="post" data-validate novalidate>
    <?= csrf_field() ?>
    <div class="form-group">
      <div class="field-wrap">
        <input id="email" type="email" name="email" placeholder=" " value="<?= e($email) ?>" autocomplete="username" required aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>">
        <label for="email">Email</label>
      </div>
      <?php if (isset($errors['email'])): ?><small class="field-error"><?= e($errors['email']) ?></small><?php endif; ?>
    </div>
    <div class="form-group">
      <div class="field-wrap">
        <input id="password" type="password" name="password" placeholder=" " autocomplete="current-password" required aria-invalid="<?= isset($errors['password']) || isset($errors['credentials']) ? 'true' : 'false' ?>">
        <label for="password">Password</label>
      </div>
      <?php if (isset($errors['password'])): ?><small class="field-error"><?= e($errors['password']) ?></small>
      <?php elseif (isset($errors['credentials'])): ?><small class="field-error"><?= e($errors['credentials']) ?></small><?php endif; ?>
    </div>
    <button class="btn btn-block" type="submit">Log in</button>
  </form>
  <p class="muted center">No account yet? <a href="register.php">Register</a></p>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
