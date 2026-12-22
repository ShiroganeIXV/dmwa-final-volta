<?php

declare(strict_types=1);

use Volta\Core\Cache;
use Volta\Services\SampleCatalog;

require dirname(__DIR__) . '/src/bootstrap.php';

if (($argv[1] ?? '') !== '--xac-nhan') {
    fwrite(STDERR, "Lệnh này xóa toàn bộ danh mục, sản phẩm và ảnh hiện có rồi nạp lại danh mục mẫu.\nTài khoản và nhật ký được giữ. Sao lưu trước, rồi chạy lại kèm --xac-nhan.\n");
    exit(1);
}
$result = SampleCatalog::replace();
Cache::flush();
printf("Đã thay bằng %d danh mục, %d sản phẩm.\n", $result['categories'], $result['products']);
