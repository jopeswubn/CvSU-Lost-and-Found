<?php
require_once __DIR__ . '/../includes/functions.php';
if (is_logged_in()) redirect('index.php');
$errors = []; $name = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? ''));
    $pw = $_POST['password'] ?? ''; $pw2 = $_POST['confirm'] ?? '';
    if (strlen($name) < 2) $errors[] = 'Name must be at least 2 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($pw) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($pw !== $pw2) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        $stmt = $conn->prepare('SELECT user_id FROM users WHERE email=?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($exists) $errors[] = 'That email is already registered.';
    }
    if (!$errors) {
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO users (full_name,email,password_hash,role,created_at) VALUES (?,?,?,\'user\',NOW())');
        $stmt->bind_param('sss', $name, $email, $hash);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();
        log_action($conn, $newId, 'register', $email);
        flash('Account created! You can log in now.');
        redirect('auth/login.php');
    }
}
$pageTitle = 'Register';
include __DIR__ . '/../includes/header.php';
?>
<div class="auth-box card">
  <h2>Create an account</h2>
  <?php foreach ($errors as $er): ?><div class="alert alert-error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" data-validate novalidate>
    <?= csrf_field() ?>
    <label>Full name<input type="text" name="name" value="<?= e($name) ?>" required minlength="2"></label>
    <label>Email<input type="email" name="email" value="<?= e($email) ?>" required></label>
    <label>Password<input type="password" name="password" required minlength="8"></label>
    <label>Confirm password<input type="password" name="confirm" data-match="password" required></label>
    <button class="btn btn-block" type="submit">Register</button>
  </form>
  <p class="muted center">Already have an account? <a href="login.php">Log in</a></p>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
