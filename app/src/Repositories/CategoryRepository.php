<?php

declare(strict_types=1);

namespace Volta\Repositories;

use Volta\Core\Cache;
use Volta\Core\Database as Db;

final class CategoryRepository
{
    public static function publicList(): array
    {
        return Cache::remember('categories', static fn (): array => Db::all("SELECT c.id, c.name, c.slug, c.description, COUNT(p.id) AS product_count,
            (SELECT i.file_name FROM products x JOIN product_images i ON i.product_id = x.id AND i.is_primary = 1
             WHERE x.category_id = c.id AND x.status = 'active' ORDER BY x.price DESC, x.id DESC LIMIT 1) AS image
            FROM categories c LEFT JOIN products p ON p.category_id = c.id AND p.status = 'active' GROUP BY c.id ORDER BY c.id"));
    }

    public static function all(): array
    {
        return Db::all('SELECT c.*, COUNT(p.id) AS product_count, COALESCE(SUM(p.stock), 0) AS units
            FROM categories c LEFT JOIN products p ON p.category_id = c.id GROUP BY c.id ORDER BY c.name');
    }

    public static function find(int $id): ?array
    {
        return Db::one('SELECT * FROM categories WHERE id = ?', [$id]);
    }

    public static function nameTaken(string $name, string $slug, int $exceptId = 0): bool
    {
        return (bool) Db::value('SELECT 1 FROM categories WHERE (name = ? OR slug = ?) AND id <> ?', [$name, $slug, $exceptId]);
    }

    public static function create(string $name, string $slug, string $description): int
    {
        return Db::insert('INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)', [$name, $slug, $description]);
    }

    public static function update(int $id, string $name, string $slug, string $description): void
    {
        Db::run('UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?', [$name, $slug, $description, $id]);
    }

    public static function productCount(int $id): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        Db::run('DELETE FROM categories WHERE id = ?', [$id]);
    }
}
