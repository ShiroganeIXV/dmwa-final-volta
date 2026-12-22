<?php

declare(strict_types=1);

namespace Volta\Services;

use Volta\Core\Database as Db;
use Volta\Repositories\ProductRepository;

final class SampleCatalog
{
    private const CATEGORIES = [
        'DT' => ['Điện thoại', 'Điện thoại thông minh từ Apple, Samsung, Xiaomi, OPPO và Sony.'],
        'LT' => ['Laptop', 'Máy tính xách tay cho học tập, văn phòng, đồ họa và chơi game.'],
        'MB' => ['Máy tính bảng', 'Máy tính bảng cho giải trí, ghi chú và làm việc di động.'],
        'DH' => ['Đồng hồ thông minh', 'Đồng hồ và vòng đeo theo dõi sức khỏe, luyện tập.'],
        'AT' => ['Âm thanh', 'Tai nghe và loa không dây.'],
        'MA' => ['Máy ảnh', 'Máy ảnh không gương lật, máy ảnh nhỏ gọn và camera hành động.'],
        'GM' => ['Máy chơi game', 'Máy chơi game và tay cầm.'],
        'TM' => ['Nhà thông minh', 'Robot hút bụi, camera an ninh và máy lọc không khí.'],
    ];

    public static function load(array $authors): array
    {
        mt_srand(2026);
        $categoryIds = [];
        foreach (self::CATEGORIES as $code => [$name, $description]) {
            $categoryIds[$code] = Db::insert('INSERT INTO categories (id, name, slug, description, created_at, updated_at) VALUES (?, ?, ?, ?, NOW() - INTERVAL 90 DAY, NOW() - INTERVAL 90 DAY)', [count($categoryIds) + 1, $name, slugify($name), $description]);
        }
        $items = self::items();
        $names = array_keys($authors);
        $counters = [];
        foreach ($items as $index => $item) {
            $counters[$item['cat']] = ($counters[$item['cat']] ?? 0) + 1;
            $sku = sprintf('%s-%03d', $item['cat'], $counters[$item['cat']]);
            $stock = match (true) {
                $item['featured'] => mt_rand(20, 90),
                $index % 23 === 7 => 0,
                $index % 9 === 4 => mt_rand(1, 8),
                default => mt_rand(12, 140),
            };
            $createdDays = mt_rand(20, 85);
            $updatedMinutes = mt_rand(60, $createdDays * 1440 - 60);
            $id = Db::insert(
                "INSERT INTO products (sku, name, slug, category_id, description, price, stock, status, specs, is_featured, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW() - INTERVAL $createdDays DAY, NOW() - INTERVAL $updatedMinutes MINUTE)",
                [$sku, $item['name'], ProductRepository::uniqueSlug($item['name']), $categoryIds[$item['cat']], $item['desc'], $item['price'], $stock, $index % 34 === 33 ? 'hidden' : 'active', $item['specs'], $item['featured'] ? 1 : 0]
            );
            foreach ($item['images'] as $image) {
                ProductRepository::addImage($id, ImageService::storeSample(DATABASE_DIR . '/seed-images/' . $image), $item['credit'], $item['source']);
            }
            if ($names && $index % 2 === 0) {
                $author = $names[$index % count($names)];
                Db::run("INSERT INTO activity_logs (user_id, username, action, entity, entity_id, detail, ip, created_at) VALUES (?, ?, 'create', 'product', ?, ?, '127.0.0.1', NOW() - INTERVAL $createdDays DAY)", [$authors[$author], $author, $id, "Thêm sản phẩm $sku {$item['name']}"]);
            }
        }
        return ['categories' => count(self::CATEGORIES), 'products' => count($items)];
    }

    public static function replace(): array
    {
        self::items();
        $old = array_column(Db::all('SELECT file_name FROM product_images'), 'file_name');
        $result = Db::transaction(static function (): array {
            Db::run('DELETE FROM products');
            Db::run('DELETE FROM categories');
            $loaded = self::load([]);
            Db::run("INSERT INTO activity_logs (user_id, username, action, entity, entity_id, detail, ip) VALUES (NULL, 'he-thong', 'update', 'product', NULL, ?, '127.0.0.1')", ["Thay danh mục mẫu bằng {$loaded['products']} sản phẩm mới"]);
            return $loaded;
        });
        $current = array_column(Db::all('SELECT file_name FROM product_images'), 'file_name');
        array_map([ImageService::class, 'remove'], array_diff($old, $current));
        return $result;
    }

    private static function items(): array
    {
        return json_decode((string) file_get_contents(DATABASE_DIR . '/san-pham.json'), true, 16, JSON_THROW_ON_ERROR);
    }
}
