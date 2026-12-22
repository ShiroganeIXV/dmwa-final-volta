<?php

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function env(string $key, string $default = ''): string
{
    $value = getenv($key);
    return $value === false || $value === '' ? $default : $value;
}

function money(int|string $value): string
{
    return number_format((int) $value, 0, ',', '.') . ' đ';
}

function number(int|string $value): string
{
    return number_format((int) $value, 0, ',', '.');
}

function datetime(?string $value): string
{
    return $value ? date('d/m/Y H:i', strtotime($value)) : 'Chưa có';
}

function image_url(?string $file, bool $thumb = false): string
{
    if (!$file) {
        return '/assets/img/chua-co-anh.svg';
    }
    return '/uploads/' . ($thumb ? preg_replace('/\.webp$/', '-nho.webp', $file) : $file);
}

function asset(string $path): string
{
    return '/assets/' . $path . '?v=' . rawurlencode(env('APP_VERSION', 'dev'));
}

function slugify(string $text): string
{
    $map = [
        'a' => 'áàảãạăắằẳẵặâấầẩẫậ', 'e' => 'éèẻẽẹêếềểễệ', 'i' => 'íìỉĩị',
        'o' => 'óòỏõọôốồổỗộơớờởỡợ', 'u' => 'úùủũụưứừửữự', 'y' => 'ýỳỷỹỵ', 'd' => 'đ',
    ];
    $text = mb_strtolower(trim($text), 'UTF-8');
    foreach ($map as $plain => $accented) {
        $text = str_replace(mb_str_split($accented), $plain, $text);
    }
    return trim((string) preg_replace('/[^a-z0-9]+/', '-', $text), '-');
}

function query_with(array $current, array $changes): string
{
    $merged = array_filter(array_merge($current, $changes), static fn ($v) => $v !== null && $v !== '');
    return $merged ? '?' . http_build_query($merged) : '?';
}

function icon(string $name, int $size = 20): string
{
    static $paths = null;
    $paths ??= require APP_ROOT . '/views/icons.php';
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? $paths['box']) . '</svg>';
}

function category_icon(string $slug): string
{
    return [
        'dien-thoai' => 'smartphone', 'laptop' => 'laptop', 'may-tinh-bang' => 'tablet', 'dong-ho-thong-minh' => 'watch',
        'am-thanh' => 'headphones', 'may-anh' => 'camera', 'may-choi-game' => 'gamepad-2', 'nha-thong-minh' => 'house',
    ][$slug] ?? 'box';
}

function spec_rows(?string $specs): array
{
    $rows = [];
    foreach (preg_split('/\R/u', (string) $specs) ?: [] as $line) {
        [$label, $value] = array_map('trim', explode(':', $line, 2)) + [1 => ''];
        if ($label !== '' && $value !== '') {
            $rows[] = [$label, $value];
        }
    }
    return $rows;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Volta\Core\Session::csrfToken()) . '">';
}

function ucfirst_vi(string $text): string
{
    return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
}
