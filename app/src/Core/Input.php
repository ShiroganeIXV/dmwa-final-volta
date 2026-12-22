<?php

declare(strict_types=1);

namespace Volta\Core;

final class Input
{
    public array $errors = [];

    public function __construct(private readonly array $source)
    {
    }

    public function raw(string $key): string
    {
        $value = $this->source[$key] ?? '';
        return is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
    }

    public function text(string $key, string $label, int $min, int $max): string
    {
        $value = $this->raw($key);
        $length = mb_strlen($value);
        if ($length < $min) {
            $this->errors[$key] = $min === 1 ? "Hãy nhập $label." : ucfirst_vi($label) . " cần ít nhất $min ký tự.";
        } elseif ($length > $max) {
            $this->errors[$key] = ucfirst_vi($label) . " tối đa $max ký tự.";
        }
        return $value;
    }

    public function integer(string $key, string $label, int $min, int $max): int
    {
        $value = $this->raw($key);
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        if ($number === false) {
            $this->errors[$key] = ucfirst_vi($label) . ' phải là số nguyên từ ' . number($min) . ' đến ' . number($max) . '.';
            return 0;
        }
        return $number;
    }

    public function choice(string $key, string $label, array $allowed): string
    {
        $value = $this->raw($key);
        if (!in_array($value, $allowed, true)) {
            $this->errors[$key] = "Hãy chọn $label hợp lệ.";
            return '';
        }
        return $value;
    }

    public function email(string $key): string
    {
        $value = $this->text($key, 'email', 1, 160);
        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$key] = 'Email chưa đúng định dạng, ví dụ ten@congty.vn.';
        }
        return $value;
    }

    public function password(string $key): string
    {
        $value = $this->source[$key] ?? '';
        $value = is_string($value) ? $value : '';
        if (mb_strlen($value) < 10 || mb_strlen($value) > 128 || !preg_match('/\p{L}/u', $value) || !preg_match('/\d/', $value)) {
            $this->errors[$key] = 'Mật khẩu cần 10 đến 128 ký tự, có cả chữ và số.';
        }
        return $value;
    }

    public function ok(): bool
    {
        return $this->errors === [];
    }
}
