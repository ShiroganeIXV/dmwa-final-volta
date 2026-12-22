<?php

declare(strict_types=1);

namespace Volta\Repositories;

use Volta\Core\Cache;
use Volta\Core\Database as Db;

final class ProductRepository
{
    public const SORTS = [
        'moi-cap-nhat' => 'p.updated_at DESC, p.id DESC',
        'cu-nhat' => 'p.updated_at ASC, p.id ASC',
        'gia-tang' => 'p.price ASC, p.id ASC',
        'gia-giam' => 'p.price DESC, p.id DESC',
    ];

    private const LIST_COLUMNS = 'p.id, p.sku, p.name, p.slug, p.price, p.stock, p.low_stock_threshold, p.status, p.specs, p.is_featured, p.created_at, p.updated_at,
        c.name AS category_name, c.slug AS category_slug, i.file_name AS image';

    private const LIST_JOINS = 'FROM products p
        JOIN categories c ON c.id = p.category_id
        LEFT JOIN product_images i ON i.product_id = p.id AND i.is_primary = 1';

    public static function search(array $filters, int $page, int $perPage, bool $publicOnly): array
    {
        $load = static function () use ($filters, $page, $perPage, $publicOnly): array {
            [$where, $params] = self::conditions($filters, $publicOnly);
            $total = (int) Db::value("SELECT COUNT(*) FROM products p $where", $params);
            $pages = max(1, (int) ceil($total / $perPage));
            $current = min(max(1, $page), $pages);
            $order = self::SORTS[$filters['sort'] ?? ''] ?? self::SORTS['moi-cap-nhat'];
            $offset = ($current - 1) * $perPage;
            $items = Db::all('SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . " $where ORDER BY $order LIMIT $perPage OFFSET $offset", $params);
            return ['items' => $items, 'total' => $total, 'page' => $current, 'pages' => $pages];
        };
        $cacheable = $publicOnly && ($filters['q'] ?? '') === '' && empty($filters['min']) && empty($filters['max']);
        return $cacheable ? Cache::remember('list:' . json_encode([$filters, $page, $perPage]), $load) : $load();
    }

    public static function featured(int $limit): array
    {
        return Cache::remember("featured:$limit", static fn (): array => Db::all('SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . "
            WHERE p.is_featured = 1 AND p.status = 'active' AND i.id IS NOT NULL ORDER BY p.category_id, p.id LIMIT $limit"));
    }

    private static function conditions(array $filters, bool $publicOnly): array
    {
        $where = [];
        $params = [];
        if ($publicOnly) {
            $where[] = "p.status = 'active'";
        } elseif (in_array($filters['status'] ?? '', ['active', 'hidden'], true)) {
            $where[] = 'p.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['low_stock'])) {
            $where[] = 'p.stock <= p.low_stock_threshold';
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = ?';
            $params[] = (int) $filters['category_id'];
        }
        if (!empty($filters['min'])) {
            $where[] = 'p.price >= ?';
            $params[] = (int) $filters['min'];
        }
        if (!empty($filters['max'])) {
            $where[] = 'p.price <= ?';
            $params[] = (int) $filters['max'];
        }
        $keyword = (string) ($filters['q'] ?? '');
        if ($keyword !== '') {
            $words = preg_split('/[^\p{L}\p{N}]+/u', $keyword, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $like = '%' . addcslashes($keyword, '%_\\') . '%';
            if (!$publicOnly) {
                $where[] = '(p.name LIKE ? OR p.sku LIKE ?)';
                array_push($params, $like, $like);
            } elseif ($words && env('SEARCH_MODE', 'fulltext') === 'fulltext') {
                $where[] = 'MATCH(p.name) AGAINST (? IN BOOLEAN MODE)';
                $params[] = implode(' ', array_map(static fn (string $w): string => "+$w*", array_slice($words, 0, 8)));
            } else {
                $where[] = 'p.name LIKE ?';
                $params[] = $like;
            }
        }
        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM products WHERE id = ?', [$id]);
    }

    public static function findPublic(string $slug): ?array
    {
        return Cache::remember("product:$slug", static function () use ($slug): ?array {
            $product = Db::one("SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p
                JOIN categories c ON c.id = p.category_id WHERE p.slug = ? AND p.status = 'active'", [$slug]);
            if ($product) {
                $product['images'] = self::images((int) $product['id']);
                $product['related'] = Db::all('SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . "
                    WHERE p.category_id = ? AND p.status = 'active' AND p.id <> ? ORDER BY p.updated_at DESC, p.id DESC LIMIT 5", [$product['category_id'], $product['id']]);
            }
            return $product;
        });
    }

    public static function skuExists(string $sku, int $exceptId = 0): bool
    {
        return (bool) Db::value('SELECT 1 FROM products WHERE sku = ? AND id <> ?', [$sku, $exceptId]);
    }

    public static function uniqueSlug(string $name, int $exceptId = 0): string
    {
        $base = substr(slugify($name) ?: 'san-pham', 0, 180);
        $slug = $base;
        for ($n = 2; Db::value('SELECT 1 FROM products WHERE slug = ? AND id <> ?', [$slug, $exceptId]); $n++) {
            $slug = "$base-$n";
        }
        return $slug;
    }

    public static function create(array $data): int
    {
        return Db::insert(
            'INSERT INTO products (sku, name, slug, category_id, description, price, stock, low_stock_threshold, status, specs, is_featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$data['sku'], $data['name'], $data['slug'], $data['category_id'], $data['description'], $data['price'], $data['stock'], $data['low_stock_threshold'], $data['status'], $data['specs'], $data['is_featured']]
        );
    }

    public static function update(int $id, array $data): void
    {
        Db::run(
            'UPDATE products SET sku = ?, name = ?, slug = ?, category_id = ?, description = ?, price = ?, stock = ?, low_stock_threshold = ?, status = ?, specs = ?, is_featured = ?, updated_at = NOW() WHERE id = ?',
            [$data['sku'], $data['name'], $data['slug'], $data['category_id'], $data['description'], $data['price'], $data['stock'], $data['low_stock_threshold'], $data['status'], $data['specs'], $data['is_featured'], $id]
        );
    }

    public static function delete(int $id): void
    {
        Db::run('DELETE FROM products WHERE id = ?', [$id]);
    }

    public static function images(int $productId): array
    {
        return Db::all('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, id', [$productId]);
    }

    public static function addImage(int $productId, string $file, string $credit = '', string $source = ''): void
    {
        $hasPrimary = Db::value('SELECT 1 FROM product_images WHERE product_id = ? AND is_primary = 1', [$productId]);
        Db::run('INSERT INTO product_images (product_id, file_name, is_primary, credit, source_url) VALUES (?, ?, ?, ?, ?)', [$productId, $file, $hasPrimary ? 0 : 1, $credit, $source]);
    }

    public static function setPrimaryImage(int $productId, int $imageId): void
    {
        Db::run('UPDATE product_images SET is_primary = (id = ?) WHERE product_id = ?', [$imageId, $productId]);
    }

    public static function removeImage(int $productId, array $image): void
    {
        Db::transaction(static function () use ($productId, $image): void {
            Db::run('DELETE FROM product_images WHERE id = ? AND product_id = ?', [$image['id'], $productId]);
            if ((int) $image['is_primary'] === 1) {
                Db::run('UPDATE product_images SET is_primary = 1 WHERE product_id = ? ORDER BY id LIMIT 1', [$productId]);
            }
        });
    }

    public static function lowStock(int $limit): array
    {
        return Db::all('SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . " WHERE p.stock <= p.low_stock_threshold ORDER BY p.stock, p.id LIMIT $limit");
    }

    public static function export(array $filters): \Generator
    {
        [$where, $params] = self::conditions($filters, false);
        $statement = Db::run('SELECT ' . self::LIST_COLUMNS . ', p.description ' . self::LIST_JOINS . " $where ORDER BY p.sku", $params);
        while ($row = $statement->fetch()) {
            yield $row;
        }
    }

    public static function statistics(): array
    {
        return Db::one("SELECT COUNT(*) AS total, COALESCE(SUM(status = 'active'), 0) AS active, COALESCE(SUM(status = 'hidden'), 0) AS hidden,
            COALESCE(SUM(stock = 0), 0) AS sold_out, COALESCE(SUM(stock <= low_stock_threshold), 0) AS low_stock, COALESCE(SUM(stock), 0) AS units, COALESCE(SUM(price * stock), 0) AS inventory_value FROM products");
    }
}
