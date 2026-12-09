<?php
// auth/login.php - log in with e-mail and password

require_once __DIR__ . '/../includes/auth_check.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$old = ['email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['email'] = trim($_POST['email'] ?? '');
    $password     = $_POST['password'] ?? '';

    if ($old['email'] === '' || $password === '') {
        $errors[] = 'Please enter your e-mail and password.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare('SELECT user_id, full_name, password_hash, role FROM users WHERE email = ?');
        $stmt->bind_param('s', $old['email']);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // One generic message so attackers cannot tell which part was wrong
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int)$user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];

            log_action($conn, $_SESSION['user_id'], 'login', 'User logged in.');
            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
        }
        $errors[] = 'Incorrect e-mail or password.';
    }
}

$page_title = 'Login';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card form-card narrow">
    <h1>Log in</h1>
    <?php if ($errors): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" action="" data-validate novalidate>
        <div class="form-group">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn">Log in</button>
        <p class="muted small">No account yet? <a href="register.php">Register here</a></p>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
