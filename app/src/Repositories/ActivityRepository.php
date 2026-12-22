<?php

declare(strict_types=1);

namespace Volta\Repositories;

use Volta\Core\Auth;
use Volta\Core\Database as Db;

final class ActivityRepository
{
    public const ACTIONS = [
        'login' => 'Đăng nhập', 'logout' => 'Đăng xuất', 'create' => 'Thêm mới', 'update' => 'Cập nhật',
        'delete' => 'Xóa', 'image' => 'Quản lý ảnh', 'password' => 'Đổi mật khẩu', 'export' => 'Xuất dữ liệu',
    ];
    public const ENTITIES = ['product' => 'Sản phẩm', 'category' => 'Danh mục', 'user' => 'Tài khoản', 'session' => 'Phiên'];

    public static function record(string $action, string $entity, ?int $entityId, string $detail): void
    {
        $user = Auth::user();
        Db::run(
            'INSERT INTO activity_logs (user_id, username, action, entity, entity_id, detail, ip) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$user['id'] ?? null, $user['username'] ?? 'he-thong', $action, $entity, $entityId, mb_substr($detail, 0, 500), $_SERVER['REMOTE_ADDR'] ?? '']
        );
    }

    public static function page(array $filters, int $page, int $perPage): array
    {
        $where = [];
        $params = [];
        foreach (['action' => self::ACTIONS, 'entity' => self::ENTITIES] as $column => $allowed) {
            if (isset($allowed[$filters[$column] ?? ''])) {
                $where[] = "$column = ?";
                $params[] = $filters[$column];
            }
        }
        if (($filters['q'] ?? '') !== '') {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $where[] = '(username LIKE ? OR detail LIKE ?)';
            array_push($params, $like, $like);
        }
        $sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $total = (int) Db::value("SELECT COUNT(*) FROM activity_logs $sql", $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $current = min(max(1, $page), $pages);
        $offset = ($current - 1) * $perPage;
        return [
            'items' => Db::all("SELECT * FROM activity_logs $sql ORDER BY created_at DESC, id DESC LIMIT $perPage OFFSET $offset", $params),
            'total' => $total, 'page' => $current, 'pages' => $pages,
        ];
    }

    public static function latest(int $limit): array
    {
        return Db::all("SELECT * FROM activity_logs ORDER BY created_at DESC, id DESC LIMIT $limit");
    }
}
