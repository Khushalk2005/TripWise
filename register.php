<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/db.php';

$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        $err = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Invalid email address.';
    } elseif (strlen($password) < 8) {
        $err = 'Password must be at least 8 characters.';
    } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $err = 'Password must include uppercase, lowercase, and a number.';
    } elseif ($password !== $confirm) {
        $err = 'Passwords do not match.';
    } else {
        $exists = $pdo->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            $err = 'Email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $st = $pdo->prepare('INSERT INTO users (name, email, password, created_at) VALUES (?, ?, ?, NOW())');
            $st->execute([$name, $email, $hash]);
            header('Location: login.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>TripWise - Register</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-lg-5 col-md-7">
        <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
          <div class="p-4 p-md-5" style="background:linear-gradient(135deg, rgba(37,99,235,.12), rgba(37,99,235,0))">
            <div class="d-flex align-items-center gap-3 mb-3">
              <div class="logo" style="width:46px;height:46px;border-radius:16px;background:linear-gradient(135deg,#2563eb,#60a5fa);display:flex;align-items:center;justify-content:center;color:#fff;box-shadow:0 12px 30px rgba(37,99,235,.25)">
                <i class="fa-solid fa-map-location-dot"></i>
              </div>
              <div>
                <div class="fw-bold fs-4">TripWise</div>
                <div class="text-muted">Create your account</div>
              </div>
            </div>

            <form method="post" class="mt-3">
              <div class="mb-3">
                <label class="form-label fw-semibold">Full Name</label>
                <input name="name" class="form-control" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" />
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Email</label>
                <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" />
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Password</label>
                <input type="password" name="password" class="form-control" required />
                <div class="form-text">Min 8 chars, include uppercase, lowercase, number.</div>
              </div>
              <div class="mb-4">
                <label class="form-label fw-semibold">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" required />
              </div>

              <?php if ($err): ?>
                <div class="alert alert-danger py-2 mb-3"><?= htmlspecialchars($err) ?></div>
              <?php endif; ?>

              <button class="btn btn-primary w-100 py-2 rounded-3 fw-semibold">
                <i class="fa-solid fa-user-plus me-2"></i> Register
              </button>

              <div class="text-center mt-3">
                Already have an account?
                <a class="text-primary fw-semibold" href="login.php">Login</a>
              </div>
            </form>
          </div>
          <div class="p-3 small text-muted" style="background:#fff">
            By continuing, you agree to a demo project for academic use.
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>

