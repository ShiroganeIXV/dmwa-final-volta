<?php

declare(strict_types=1);

use Volta\Services\ImageService;

require dirname(__DIR__) . '/src/bootstrap.php';

$files = glob(DATABASE_DIR . '/seed-images/*.webp');
foreach ($files as $file) {
    ImageService::storeSample($file);
}
printf("Đã nạp %d ảnh mẫu.\n", count($files));
