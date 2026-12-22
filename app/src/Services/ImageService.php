<?php

declare(strict_types=1);

namespace Volta\Services;

use RuntimeException;

final class ImageService
{
    private const LOADERS = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'];
    private const MAX_BYTES = 3 * 1024 * 1024;
    private const MAX_PIXELS = 24_000_000;

    public static function uploads(array $files): array
    {
        $list = [];
        foreach ((array) ($files['error'] ?? []) as $index => $error) {
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $list[] = ['error' => $error, 'tmp' => $files['tmp_name'][$index], 'size' => $files['size'][$index]];
        }
        return $list;
    }

    public static function storeUpload(array $upload): string
    {
        if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['size'] > self::MAX_BYTES) {
            throw new RuntimeException('Ảnh vượt quá 3 MB. Hãy chọn ảnh nhỏ hơn.');
        }
        if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp'])) {
            throw new RuntimeException('Ảnh tải lên không trọn vẹn. Hãy thử lại.');
        }
        return self::store($upload['tmp']);
    }

    public static function store(string $path, ?string $name = null): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $size = @getimagesize($path);
        if (!isset(self::LOADERS[$mime]) || $size === false || $size['mime'] !== $mime) {
            throw new RuntimeException('Chỉ nhận ảnh JPG, PNG hoặc WebP.');
        }
        if ($size[0] * $size[1] > self::MAX_PIXELS) {
            throw new RuntimeException('Ảnh có kích thước quá lớn, tối đa 24 megapixel.');
        }
        $image = @(self::LOADERS[$mime])($path);
        if (!$image) {
            throw new RuntimeException('Không đọc được ảnh này. Hãy chọn ảnh khác.');
        }
        $name ??= bin2hex(random_bytes(12));
        self::write($image, $size[0], $size[1], 1000, "$name.webp");
        self::write($image, $size[0], $size[1], 400, "$name-nho.webp");
        return "$name.webp";
    }

    public static function storeSample(string $path): string
    {
        return self::store($path, substr(hash('sha256', basename($path)), 0, 24));
    }

    private static function write(\GdImage $source, int $width, int $height, int $limit, string $name): void
    {
        $ratio = min(1, $limit / max($width, $height));
        $newWidth = max(1, (int) round($width * $ratio));
        $newHeight = max(1, (int) round($height * $ratio));
        $target = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        if (!imagewebp($target, STORAGE_DIR . '/uploads/' . $name, 80)) {
            throw new RuntimeException('Không lưu được ảnh lên máy chủ.');
        }
        chmod(STORAGE_DIR . '/uploads/' . $name, 0644);
    }

    public static function remove(string $file): void
    {
        if (preg_match('/^[a-f0-9]{24}\.webp$/', $file)) {
            @unlink(STORAGE_DIR . '/uploads/' . $file);
            @unlink(STORAGE_DIR . '/uploads/' . str_replace('.webp', '-nho.webp', $file));
        }
    }
}
