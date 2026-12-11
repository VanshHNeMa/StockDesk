<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
if (current_user()) { header('Location: index.php'); exit; }
$error = '';
$fullName = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if ($fullName === '' || mb_strlen($fullName) > 100) {
        $error = 'Enter your full name (up to 100 characters).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < MIN_PASSWORD_LENGTH) {
        $error = 'Password must be at least ' . MIN_PASSWORD_LENGTH . ' characters.';
    } elseif (!hash_equals($password, $confirm)) {
        $error = 'Passwords do not match.';
    } else {
        $exists = $pdo->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            // Promote the very first registered user to admin on a fresh install.
            $userCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            $role = $userCount === 0 ? 'admin' : 'staff';
            $stmt = $pdo->prepare("INSERT INTO users(full_name, email, password_hash, role, status) VALUES(?, ?, ?, ?, 'active')");
            $stmt->execute([$fullName, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
            $newId = (int)$pdo->lastInsertId();

            session_regenerate_id(true);
            $_SESSION['user'] = [
                'user_id' => $newId,
                'full_name' => $fullName,
                'email' => $email,
                'role' => $role,
                'status' => 'active',
            ];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            flash('Account created! Welcome to StockDesk.');
            header('Location: index.php');
            exit;
        }
    }
}
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Sign up · StockDesk</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/app.css" rel="stylesheet">
</head>
<body class="login-page">
  <main class="login-card">
    <div class="brand-mark">S</div>
    <h1>Create account</h1>
    <p class="muted">Join StockDesk Inventory Control</p>
    <?php if ($error): ?>
      <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" autocomplete="on" class="auth-form">
      <?= csrf_field() ?>
      <label class="form-label" for="full_name">Full name</label>
      <input class="form-control mb-3" type="text" name="full_name" id="full_name" maxlength="100" value="<?= e($fullName) ?>" required autofocus>

      <label class="form-label" for="email">Email</label>
      <input class="form-control mb-3" type="email" name="email" id="email" maxlength="190" value="<?= e($email) ?>" required>

      <label class="form-label" for="password">Password</label>
      <div class="password-field mb-1">
        <input class="form-control" type="password" name="password" id="password" minlength="<?= MIN_PASSWORD_LENGTH ?>" required>
        <button class="toggle-password" type="button" data-target="password" aria-label="Show password">Show</button>
      </div>
      <small class="muted d-block mb-3">At least <?= MIN_PASSWORD_LENGTH ?> characters.</small>

      <label class="form-label" for="confirm_password">Confirm password</label>
      <div class="password-field mb-4">
        <input class="form-control" type="password" name="confirm_password" id="confirm_password" minlength="<?= MIN_PASSWORD_LENGTH ?>" required>
        <button class="toggle-password" type="button" data-target="confirm_password" aria-label="Show password">Show</button>
      </div>

      <button class="btn btn-primary w-100" type="submit">Create account</button>
    </form>
    <div class="auth-links mt-4">
      <span>Already have an account? <a href="login.php">Sign in</a></span>
      <a href="index.php">← Back to overview</a>
    </div>
  </main>
  <script src="assets/app.js"></script>
</body>
</html>
