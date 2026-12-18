<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invalid Invoice Token - Verification Failed</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f8fafc;
            color: #1e293b;
            font-family: system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .error-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            border: 1px solid #fee2e2;
            max-width: 480px;
            width: 100%;
            overflow: hidden;
            text-align: center;
            padding: 40px 24px;
        }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="text-danger mb-3">
            <i class="bi bi-x-circle-fill" style="font-size: 3.5rem;"></i>
        </div>
        <h4 class="fw-bold mb-2">Invoice Not Found or Unverified</h4>
        <p class="text-muted small mb-4">
            The verification token provided in this QR code or URL does not match any authentic transaction in our official records.
        </p>
        <div class="alert alert-warning py-2 px-3 small text-start">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> Please check if the invoice QR was scanned correctly or contact the pharmacy dispensary directly.
        </div>
    </div>
</body>
</html>
