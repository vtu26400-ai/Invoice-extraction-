<?php
require_once 'config.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false;

    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user) {
        $lockedOut = false;
        if ($user['failed_attempts'] >= 3 && $user['lockout_time']) {
            $lockoutTime = strtotime($user['lockout_time']);
            $currentTime = time();
            if ($currentTime < $lockoutTime) {
                $error = "Account locked due to too many failed attempts. Try again in " . ceil(($lockoutTime - $currentTime) / 60) . " minutes.";
                $lockedOut = true;
            } else {
                $pdo->prepare("UPDATE admin_users SET failed_attempts = 0, lockout_time = NULL WHERE id = ?")->execute([$user['id']]);
                $user['failed_attempts'] = 0;
            }
        }

        if (!$lockedOut) {
            if (password_verify($password, $user['password'])) {
                // Reset lockout on success
                $pdo->prepare("UPDATE admin_users SET failed_attempts = 0, lockout_time = NULL WHERE id = ?")->execute([$user['id']]);
                
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    $pdo->prepare("UPDATE admin_users SET remember_token = ? WHERE id = ?")->execute([$token, $user['id']]);
                    setcookie('remember_token', $token, time() + (86400 * 30), "/"); // 30 days
                }

                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                header("Location: dashboard.php");
                exit();
            } else {
                $attempts = $user['failed_attempts'] + 1;
                if ($attempts >= 3) {
                    $lockoutTime = date('Y-m-d H:i:s', time() + (5 * 60)); // 5 minutes lockout
                    $pdo->prepare("UPDATE admin_users SET failed_attempts = ?, lockout_time = ? WHERE id = ?")->execute([$attempts, $lockoutTime, $user['id']]);
                    $error = "Invalid password! Account locked for 5 minutes.";
                } else {
                    $pdo->prepare("UPDATE admin_users SET failed_attempts = ? WHERE id = ?")->execute([$attempts, $user['id']]);
                    $error = "Invalid username or password!";
                }
            }
        }
    } else {
        $error = "Invalid username or password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - E-Bills Extraction system</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body>

<div class="auth-wrapper">
    <div class="glass-panel auth-card fade-in">
        <div class="text-center mb-4">
            <h2 class="fw-bold" style="color: var(--primary);">E-Bills AI</h2>
            <p class="text-muted">Extract data from receipts instantly.</p>
        </div>
        
        <?php if($error): ?>
            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input type="text" class="form-control form-control-lg" id="username" name="username" required value="admin">
            </div>
            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <input type="password" class="form-control form-control-lg" id="password" name="password" required value="admin123">
                    <button class="btn btn-outline-secondary" type="button" id="togglePassword"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <div class="mb-4 form-check text-start">
                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                <label class="form-check-label text-muted" for="remember">Remember Me</label>
            </div>
            <button type="submit" class="btn btn-primary-custom w-100 btn-lg text-white mb-3">Login to Dashboard</button>
            <div class="text-center">
                <a href="register.php" class="text-decoration-none text-muted">Don't have an account? Register here</a>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('togglePassword').addEventListener('click', function () {
        const passwordInput = document.getElementById('password');
        const icon = this.querySelector('i');
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
