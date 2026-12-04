<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Không tìm thấy trang | AGRI STORE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
<div class="card shadow-sm border-0 text-center p-4 p-md-5" style="max-width: 480px;">
    <div class="text-warning mb-3"><i class="bi bi-compass" style="font-size: 3.5rem;"></i></div>
    <h1 class="h3 fw-bold">404 - Không tìm thấy trang</h1>
    <p class="text-muted mb-4">Đường dẫn bạn truy cập không tồn tại hoặc đã được di chuyển.</p>
    <div class="d-flex justify-content-center gap-2">
        <a href="<?= e(url('/dashboard')) ?>" class="btn btn-success">Về Tổng quan</a>
    </div>
</div>
</body>
</html>
