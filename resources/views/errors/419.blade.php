<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>419 — Session Expired | Smart Pharmacy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; color: #1e293b; min-height: 100vh; display: flex; align-items: center; justify-content: center; margin: 0; }
        .error-card { background: #ffffff; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.06); padding: 48px; max-width: 520px; text-align: center; border: 1px solid rgba(0,0,0,0.06); }
        .icon-circle { width: 80px; height: 80px; border-radius: 50%; background: #fffbeb; color: #d97706; display: inline-flex; align-items: center; justify-content: center; font-size: 36px; margin-bottom: 24px; }
        .btn-home { background: #0284c7; color: #fff; border-radius: 10px; padding: 10px 24px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .btn-home:hover { background: #0369a1; color: #fff; }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="icon-circle">
            <i class="bi bi-clock-history"></i>
        </div>
        <h1 class="h3 fw-bold mb-2">419 — Security Token Expired</h1>
        <p class="text-muted mb-4">
            Your pharmacy session has expired due to inactivity. Please refresh your browser or log in again to continue dispensing securely.
        </p>
        <div class="d-flex justify-content-center gap-2">
            <a href="javascript:location.reload()" class="btn btn-outline-secondary px-3 py-2 fw-semibold">
                <i class="bi bi-arrow-clockwise me-1"></i> Refresh Page
            </a>
            <a href="{{ route('login') }}" class="btn-home">
                <i class="bi bi-box-arrow-in-right"></i> Login Again
            </a>
        </div>
    </div>
</body>
</html>
