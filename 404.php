<?php
http_response_code(404);
require_once __DIR__ . '/includes/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Not Found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
    <div class="text-center">
        <i class="bi bi-search text-warning" style="font-size: 4rem;"></i>
        <h1 class="mt-3">404 Not Found</h1>
        <p class="text-muted">The page you're looking for doesn't exist.</p>
        <a href="<?= route('home') ?>" class="btn btn-primary mt-3">Go Home</a>
    </div>
</body>
</html>