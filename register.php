<?php
/**
 * Register Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (auth_check()) {
    redirect(auth_is_admin() ? route('admin_dashboard') : route('dashboard'));
}

$errors = [];
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!security_validate_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid CSRF token';
    } else {
        $formData = [
            'first_name' => trim($_POST['first_name'] ?? ''),
            'last_name' => trim($_POST['last_name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'confirm_password' => $_POST['confirm_password'] ?? '',
        ];

        if (empty($formData['first_name'])) $errors[] = 'First name is required';
        if (empty($formData['last_name'])) $errors[] = 'Last name is required';
        if (empty($formData['email']) || !security_validate_email($formData['email'])) $errors[] = 'Valid email is required';
        if (empty($formData['phone']) || !security_validate_phone($formData['phone'])) $errors[] = 'Valid phone number is required';
        if (strlen($formData['password']) < 8) $errors[] = 'Password must be at least 8 characters';
        if ($formData['password'] !== $formData['confirm_password']) $errors[] = 'Passwords do not match';

        if (empty($errors)) {
            $existing = db()->fetchOne("SELECT id FROM customers WHERE email = ? OR phone = ?", [$formData['email'], $formData['phone']]);
            if ($existing) {
                $errors[] = 'Email or phone already registered';
            }
        }

        if (empty($errors)) {
            $customerUid = security_generate_secure_token(16);
            $passwordHash = security_hash_password($formData['password']);

            $id = db()->insert('customers', [
                'customer_uid' => $customerUid,
                'first_name' => $formData['first_name'],
                'last_name' => $formData['last_name'],
                'email' => $formData['email'],
                'phone' => $formData['phone'],
                'password_hash' => $passwordHash,
                'is_verified' => 1,
                'status' => 'active',
            ]);

            if ($id) {
                flash('success', 'Registration successful! Please login.');
                redirect(route('login'));
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}

$pageTitle = 'Register';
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
        <div class="w-100" style="max-width: 480px;">
            <div class="text-center mb-4">
                <a href="<?= route('home') ?>" class="text-decoration-none">
                    <i class="bi bi-credit-card-2-front text-primary" style="font-size: 3rem;"></i>
                </a>
                <h2 class="mt-3 fw-bold">Create Account</h2>
                <p class="text-muted">Join our secure payment platform</p>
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

                    <form method="POST">
                        <?= csrf_field() ?>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">First Name</label>
                                <input type="text" class="form-control" name="first_name" value="<?= h($formData['first_name'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Last Name</label>
                                <input type="text" class="form-control" name="last_name" value="<?= h($formData['last_name'] ?? '') ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Email Address</label>
                                <input type="email" class="form-control" name="email" value="<?= h($formData['email'] ?? '') ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" name="phone" value="<?= h($formData['phone'] ?? '') ?>" placeholder="+8801XXXXXXXXX" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Password</label>
                                <input type="password" class="form-control" name="password" required minlength="8">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" class="form-control" name="confirm_password" required minlength="8">
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary w-100 py-2">
                                <i class="bi bi-person-plus me-1"></i>Create Account
                            </button>
                        </div>
                    </form>

                    <div class="text-center mt-3">
                        <p class="text-muted mb-0">Already have an account? <a href="<?= route('login') ?>">Sign In</a></p>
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