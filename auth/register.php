<?php
// auth/register.php - create a new account (role is always 'user')

require_once __DIR__ . '/../includes/auth_check.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$old = ['full_name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['full_name'] = trim($_POST['full_name'] ?? '');
    $old['email']     = trim($_POST['email'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (mb_strlen($old['full_name']) < 2 || mb_strlen($old['full_name']) > 100) {
        $errors[] = 'Full name must be between 2 and 100 characters.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 100) {
        $errors[] = 'Please enter a valid e-mail address (max 100 characters).';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must be at least 8 characters and contain a letter and a number.';
    }
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare('SELECT user_id FROM users WHERE email = ?');
        $stmt->bind_param('s', $old['email']);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = 'That e-mail address is already registered.';
        }
        $stmt->close();
    }

    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, password_hash, role, created_at) VALUES (?, ?, ?, 'user', NOW())");
        $stmt->bind_param('sss', $old['full_name'], $old['email'], $password_hash);
        $stmt->execute();
        $new_user_id = $stmt->insert_id;
        $stmt->close();

        log_action($conn, $new_user_id, 'register', 'New account created: ' . $old['email']);
        set_flash('success', 'Account created! You can now log in.');
        redirect('auth/login.php'); // PRG
    }
}

$page_title = 'Register';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card form-card narrow">
    <h1>Create an account</h1>
    <?php if ($errors): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" action="" data-validate novalidate>
        <div class="form-group">
            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required minlength="2" maxlength="100">
        </div>
        <div class="form-group">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required maxlength="100">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required minlength="8" data-confirm-with="confirm_password">
            <div class="form-hint">At least 8 characters, with a letter and a number.</div>
        </div>
        <div class="form-group">
            <label for="confirm_password">Confirm password</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>
        <button type="submit" class="btn">Register</button>
        <p class="muted small">Already have an account? <a href="login.php">Log in</a></p>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
