<?php

declare(strict_types=1);

use Volta\Controllers\{ActivityController, AuthController, CategoryController, DashboardController, ProductController, ShopController, UserController};
use Volta\Core\{HttpException, Logger, Router, View};

require dirname(__DIR__) . '/src/bootstrap.php';

$router = new Router();
$router->add('GET', '/', [ShopController::class, 'home']);
$router->add('GET', '/san-pham', [ShopController::class, 'index']);
$router->add('GET', '/san-pham/{slug}', [ShopController::class, 'show']);
$router->add('GET', '/health', [ShopController::class, 'health']);
$router->add('GET', '/quan-tri/dang-nhap', [AuthController::class, 'form']);
$router->add('POST', '/quan-tri/dang-nhap', [AuthController::class, 'login']);
$router->add('POST', '/quan-tri/dang-xuat', [AuthController::class, 'logout'], 'login');
$router->add('GET', '/quan-tri/mat-khau', [AuthController::class, 'passwordForm'], 'login');
$router->add('POST', '/quan-tri/mat-khau', [AuthController::class, 'changePassword'], 'login');
$router->add('GET', '/quan-tri', [DashboardController::class, 'index'], 'login');
$router->add('GET', '/quan-tri/san-pham', [ProductController::class, 'index'], 'login');
$router->add('GET', '/quan-tri/san-pham/xuat-csv', [ProductController::class, 'export'], 'login');
$router->add('GET', '/quan-tri/san-pham/them', [ProductController::class, 'create'], 'login');
$router->add('POST', '/quan-tri/san-pham/them', [ProductController::class, 'store'], 'login');
$router->add('GET', '/quan-tri/san-pham/{id}', [ProductController::class, 'edit'], 'login');
$router->add('POST', '/quan-tri/san-pham/{id}', [ProductController::class, 'update'], 'login');
$router->add('POST', '/quan-tri/san-pham/{id}/xoa', [ProductController::class, 'destroy'], 'login');
$router->add('POST', '/quan-tri/san-pham/{id}/anh/{imageId}/chinh', [ProductController::class, 'primaryImage'], 'login');
$router->add('POST', '/quan-tri/san-pham/{id}/anh/{imageId}/xoa', [ProductController::class, 'deleteImage'], 'login');
$router->add('GET', '/quan-tri/danh-muc', [CategoryController::class, 'index'], 'login');
$router->add('GET', '/quan-tri/danh-muc/them', [CategoryController::class, 'create'], 'login');
$router->add('POST', '/quan-tri/danh-muc/them', [CategoryController::class, 'store'], 'login');
$router->add('GET', '/quan-tri/danh-muc/{id}', [CategoryController::class, 'edit'], 'login');
$router->add('POST', '/quan-tri/danh-muc/{id}', [CategoryController::class, 'update'], 'login');
$router->add('POST', '/quan-tri/danh-muc/{id}/xoa', [CategoryController::class, 'destroy'], 'login');
$router->add('GET', '/quan-tri/tai-khoan', [UserController::class, 'index'], 'admin');
$router->add('GET', '/quan-tri/tai-khoan/them', [UserController::class, 'create'], 'admin');
$router->add('POST', '/quan-tri/tai-khoan/them', [UserController::class, 'store'], 'admin');
$router->add('GET', '/quan-tri/tai-khoan/{id}', [UserController::class, 'edit'], 'admin');
$router->add('POST', '/quan-tri/tai-khoan/{id}', [UserController::class, 'update'], 'admin');
$router->add('POST', '/quan-tri/tai-khoan/{id}/xoa', [UserController::class, 'destroy'], 'admin');
$router->add('GET', '/quan-tri/nhat-ky', [ActivityController::class, 'index'], 'admin');

$path = rawurldecode((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));
if ($path !== '/' && str_ends_with($path, '/')) {
    $path = rtrim($path, '/') ?: '/';
}
if (str_starts_with($path, '/quan-tri')) {
    header('Cache-Control: no-store');
}

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
} catch (HttpException $error) {
    View::render('errors/message', ['title' => match ($error->status) {
        403 => 'Bạn không có quyền xem trang này',
        404 => 'Không tìm thấy trang',
        405 => 'Thao tác không hợp lệ',
        419 => 'Phiên làm việc đã hết hạn',
        default => 'Yêu cầu không thực hiện được',
    }, 'message' => $error->getMessage(), 'status' => $error->status], 'bare', $error->status);
} catch (Throwable $error) {
    Logger::error($error);
    $databaseDown = $error instanceof PDOException && in_array((int) ($error->errorInfo[1] ?? $error->getCode()), [2002, 2006, 2013, 1045, 1040], true);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    View::render('errors/message', [
        'title' => $databaseDown ? 'Cửa hàng tạm thời gián đoạn' : 'Máy chủ gặp lỗi',
        'message' => $databaseDown ? 'Chưa kết nối được tới kho dữ liệu sản phẩm. Hãy tải lại trang sau ít phút.' : 'Yêu cầu chưa được xử lý. Lỗi đã được ghi lại để kỹ thuật kiểm tra.',
        'status' => $databaseDown ? 503 : 500,
    ], 'bare', $databaseDown ? 503 : 500);
}
