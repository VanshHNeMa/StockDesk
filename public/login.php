<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
if (current_user()) { header('Location: index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $stmt = $pdo->prepare("SELECT user_id, full_name, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]); $user = $stmt->fetch();
    if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        unset($user['password_hash']); $_SESSION['user'] = $user; $_SESSION['csrf'] = bin2hex(random_bytes(32));
        header('Location: index.php'); exit;
    }
    $error = 'Email or password is incorrect, or this account is inactive.';
}
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Sign in · StockDesk</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/app.css" rel="stylesheet">
</head>
<body class="login-page">
  <main class="login-card">
    <div class="brand-mark">S</div>
    <h1>StockDesk</h1>
    <p class="muted">Stock Management System</p>
    <?php if ($error): ?>
      <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" autocomplete="on" class="auth-form">
      <?= csrf_field() ?>
      <label class="form-label" for="email">Email</label>
      <input class="form-control mb-3" type="email" name="email" id="email" required autofocus>

      <label class="form-label" for="password">Password</label>
      <div class="password-field mb-4">
        <input class="form-control" type="password" name="password" id="password" required>
        <button class="toggle-password" type="button" data-target="password" aria-label="Show password">Show</button>
      </div>

      <button class="btn btn-primary w-100" type="submit">Sign in</button>
    </form>
    <div class="auth-links mt-4">
      <span>New here? <a href="register.php">Create an account</a></span>
      <a href="index.php">← Back to overview</a>
    </div>
  </main>
  <script src="assets/app.js"></script>
</body>
</html>
