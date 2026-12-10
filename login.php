<?php
/**
 * Login Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (auth_check()) {
    redirect(auth_is_admin() ? route('admin_dashboard') : route('dashboard'));
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!security_validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        if (!$email || !$password) {
            $errors[] = 'Email and password are required';
        } elseif (!security_validate_email($email)) {
            $errors[] = 'Invalid email format';
        } else {
            // Admins live in the `admins` table, customers in `customers`.
            $isAdminLogin = false;
            $user = db()->fetchOne("SELECT * FROM admins WHERE email = ? AND status = 'active'", [$email]);
            if ($user) {
                $isAdminLogin = true;
            } else {
                $user = db()->fetchOne("SELECT * FROM customers WHERE email = ? AND status = 'active'", [$email]);
            }

            if ($user && security_verify_password($password, $user['password_hash'])) {
                auth_login($user, $remember);

                // Update last login
                if ($isAdminLogin) {
                    db()->update('admins', ['last_login' => date('Y-m-d H:i:s'), 'last_ip' => $_SERVER['REMOTE_ADDR'] ?? null], 'id = ?', [$user['id']]);
                } else {
                    db()->update('customers', ['last_login' => date('Y-m-d H:i:s')], 'id = ?', [$user['id']]);
                }

                // Only allow same-site relative redirects (prevents open redirect)
                $redirect = (string)($_GET['redirect'] ?? '');
                if ($redirect === '' || $redirect[0] !== '/' || str_starts_with($redirect, '//') || str_contains($redirect, '\\')) {
                    $redirect = auth_is_admin() ? route('admin_dashboard') : route('dashboard');
                }
                redirect($redirect);
            } else {
                $errors[] = 'Invalid email or password';
                logger_security('Failed login attempt', ['email' => $email, 'ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
            }
        }
    }
}

$pageTitle = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> - <?= h(config('site_name', APP_NAME)) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= asset('css/dashboard.css') ?>" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="min-vh-100 d-flex align-items-center justify-content-center py-5 px-3">
        <div class="w-100" style="max-width: 420px;">
            <div class="text-center mb-4">
                <a href="<?= route('home') ?>" class="text-decoration-none">
                    <i class="bi bi-credit-card-2-front text-primary" style="font-size: 3rem;"></i>
                </a>
                <h2 class="mt-3 fw-bold">Welcome Back</h2>
                <p class="text-muted">Sign in to your account</p>
            </div>

            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                            <li><?= h($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <?php if (flash('error')): ?>
                    <div class="alert alert-danger"><?= h(flash('error')) ?></div>
                    <?php endif; ?>
                    <?php if (flash('success')): ?>
                    <div class="alert alert-success"><?= h(flash('success')) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="redirect" value="<?= h($_GET['redirect'] ?? '') ?>">

                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" name="email" value="<?= h($email) ?>" required autofocus>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" name="remember" id="remember">
                            <label class="form-check-label" for="remember">Remember me</label>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Sign In
                        </button>
                    </form>

                    <div class="text-center mt-4">
                        <p class="text-muted mb-1">Don't have an account? <a href="<?= route('register') ?>">Register</a></p>
                        <p class="text-muted mb-0"><a href="<?= route('forgot_password') ?>">Forgot password?</a></p>
                    </div>
                </div>
            </div>

            <div class="text-center mt-3 text-muted small">
                <p class="mb-0">&copy; <?= date('Y') ?> <?= h(config('site_name', APP_NAME)) ?></p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>