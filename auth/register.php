<?php
require_once __DIR__ . '/../includes/functions.php';
if (is_logged_in()) redirect('index.php');
$errors = [];
$firstName = $lastName = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $firstName = trim((string)($_POST['first_name'] ?? ''));
    $lastName = trim((string)($_POST['last_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pw = $_POST['password'] ?? '';
    $pw2 = $_POST['confirm'] ?? '';
    if (mb_strlen($firstName) < 2 || mb_strlen($firstName) > 100) $errors['first_name'] = 'First name must be between 2 and 100 characters.';
    if (mb_strlen($lastName) < 2 || mb_strlen($lastName) > 100) $errors['last_name'] = 'Last name must be between 2 and 100 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
    if (!is_string($pw) || strlen($pw) < 8) $errors['password'] = 'Password must be at least 8 characters.';
    if (!is_string($pw2) || $pw !== $pw2) $errors['confirm'] = 'Passwords do not match.';
    if (!$errors) {
        $stmt = $conn->prepare('SELECT user_id FROM users WHERE email=?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($exists) $errors['email'] = 'That email is already registered.';
    }
    if (!$errors) {
        $name = $firstName . ' ' . $lastName;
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
  <form method="post" data-validate novalidate>
    <?= csrf_field() ?>
    <fieldset class="name-fields">
      <legend>Name</legend>
      <div class="form-row">
        <div class="form-group">
          <div class="field-wrap">
            <input id="first_name" type="text" name="first_name" placeholder=" " value="<?= e($firstName) ?>" autocomplete="given-name" required minlength="2" maxlength="100">
            <label for="first_name">First name</label>
          </div>
          <?php if (isset($errors['first_name'])): ?><small class="field-error"><?= e($errors['first_name']) ?></small><?php endif; ?>
        </div>
        <div class="form-group">
          <div class="field-wrap">
            <input id="last_name" type="text" name="last_name" placeholder=" " value="<?= e($lastName) ?>" autocomplete="family-name" required minlength="2" maxlength="100">
            <label for="last_name">Last name</label>
          </div>
          <?php if (isset($errors['last_name'])): ?><small class="field-error"><?= e($errors['last_name']) ?></small><?php endif; ?>
        </div>
      </div>
    </fieldset>
    <div class="form-group">
      <div class="field-wrap">
        <input id="email" type="email" name="email" placeholder=" " value="<?= e($email) ?>" autocomplete="email" required aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>">
        <label for="email">Email</label>
      </div>
      <?php if (isset($errors['email'])): ?><small class="field-error"><?= e($errors['email']) ?></small><?php endif; ?>
    </div>
    <div class="form-group">
      <div class="field-wrap">
        <input id="password" type="password" name="password" placeholder=" " autocomplete="new-password" required minlength="8" aria-invalid="<?= isset($errors['password']) ? 'true' : 'false' ?>">
        <label for="password">Password</label>
      </div>
      <?php if (isset($errors['password'])): ?><small class="field-error"><?= e($errors['password']) ?></small><?php endif; ?>
    </div>
    <div class="form-group">
      <div class="field-wrap">
        <input id="confirm" type="password" name="confirm" placeholder=" " autocomplete="new-password" data-match="password" required aria-invalid="<?= isset($errors['confirm']) ? 'true' : 'false' ?>">
        <label for="confirm">Confirm password</label>
      </div>
      <?php if (isset($errors['confirm'])): ?><small class="field-error"><?= e($errors['confirm']) ?></small><?php endif; ?>
    </div>
    <button class="btn btn-block" type="submit">Register</button>
  </form>
  <p class="muted center">Already have an account? <a href="login.php">Log in</a></p>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
