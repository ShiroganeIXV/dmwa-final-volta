<?php

declare(strict_types=1);

use Volta\Core\Database as Db;

require '/var/www/app/src/bootstrap.php';

$target = (int) ($argv[1] ?? 20000);
$base = Db::all('SELECT p.*, i.file_name FROM products p JOIN product_images i ON i.product_id = p.id AND i.is_primary = 1');
$existing = (int) Db::value('SELECT COUNT(*) FROM products');
mt_srand(7);
for ($n = $existing; $n < $target; $n += 500) {
    $rows = [];
    $params = [];
    for ($k = $n; $k < min($n + 500, $target); $k++) {
        $source = $base[$k % count($base)];
        $rows[] = '(?,?,?,?,?,?,?,?,NOW() - INTERVAL ? MINUTE,NOW() - INTERVAL ? MINUTE)';
        $updated = mt_rand(1, 500000);
        array_push($params, "TAI-$k", $source['name'] . " lô $k", "tai-$k", $source['category_id'], $source['description'], max(100000, $source['price'] + mt_rand(-500, 500) * 1000), mt_rand(0, 200), 'active', $updated + mt_rand(0, 9999), $updated);
    }
    Db::run('INSERT INTO products (sku,name,slug,category_id,description,price,stock,status,created_at,updated_at) VALUES ' . implode(',', $rows), $params);
}
Db::run("INSERT INTO product_images (product_id, file_name, is_primary) SELECT p.id, (SELECT file_name FROM product_images ORDER BY id LIMIT 1), 1 FROM products p WHERE p.sku LIKE 'TAI-%'");
echo Db::value('SELECT COUNT(*) FROM products'), " sản phẩm\n";
