<?php

declare(strict_types=1);

use Volta\Core\{Cache, Database as Db};
use Volta\Repositories\{ProductRepository, UserRepository};
use Volta\Services\ImageService;

require dirname(__DIR__) . '/src/bootstrap.php';

if ((int) Db::value('SELECT COUNT(*) FROM users') > 0) {
    fwrite(STDERR, "Cơ sở dữ liệu đã có dữ liệu, không nạp lại.\n");
    exit(0);
}
$password = env('SEED_PASSWORD');
if (strlen($password) < 10) {
    fwrite(STDERR, "Hãy đặt SEED_PASSWORD từ 10 ký tự trở lên.\n");
    exit(1);
}
mt_srand(2026);

$users = [
    ['quantri', 'Trần Minh Quân', 'admin'], ['lananh', 'Nguyễn Lan Anh', 'admin'],
    ['hoangnam', 'Phạm Hoàng Nam', 'staff'], ['thuhuong', 'Lê Thu Hương', 'staff'],
    ['ducanh', 'Vũ Đức Anh', 'staff'], ['ngocmai', 'Đỗ Ngọc Mai', 'staff'],
    ['quanghuy', 'Bùi Quang Huy', 'staff'], ['baotran', 'Đặng Bảo Trân', 'staff'],
    ['tuankiet', 'Hồ Tuấn Kiệt', 'staff'], ['khanhlinh', 'Ngô Khánh Linh', 'staff'],
];
$userIds = [];
foreach ($users as [$username, $name, $role]) {
    $userIds[$username] = UserRepository::create(['username' => $username, 'full_name' => $name, 'email' => "$username@volta.example", 'password' => $password, 'role' => $role, 'is_active' => 1]);
}

$categories = [
    'DT' => ['Điện thoại', 'Điện thoại thông minh từ Apple, Samsung, Xiaomi và các hãng khác.'],
    'LT' => ['Laptop', 'Máy tính xách tay cho học tập, văn phòng và đồ họa.'],
    'MB' => ['Máy tính bảng', 'Máy tính bảng cho giải trí, ghi chú và làm việc di động.'],
    'DH' => ['Đồng hồ thông minh', 'Đồng hồ và vòng đeo theo dõi sức khỏe, luyện tập.'],
    'AT' => ['Âm thanh', 'Tai nghe, loa và máy nghe nhạc.'],
    'MA' => ['Máy ảnh', 'Máy ảnh không gương lật, DSLR và compact.'],
    'GM' => ['Máy chơi game', 'Máy chơi game, tay cầm và kính thực tế ảo.'],
    'TM' => ['Máy tính mini và nhà thông minh', 'Máy tính cỡ nhỏ, bo mạch và thiết bị nhà thông minh.'],
];
$categoryIds = [];
foreach ($categories as $code => [$name, $description]) {
    $categoryIds[$code] = Db::insert('INSERT INTO categories (name, slug, description, created_at, updated_at) VALUES (?, ?, ?, NOW() - INTERVAL 90 DAY, NOW() - INTERVAL 90 DAY)', [$name, slugify($name), $description]);
}

$items = json_decode((string) file_get_contents(DATABASE_DIR . '/san-pham.json'), true, 16, JSON_THROW_ON_ERROR);
$staff = array_keys(array_filter(array_column($users, 2, 0), static fn ($role) => $role === 'staff'));
$counters = [];
foreach ($items as $index => $item) {
    $counters[$item['cat']] = ($counters[$item['cat']] ?? 0) + 1;
    $sku = sprintf('%s-%03d', $item['cat'], $counters[$item['cat']]);
    $stock = match (true) {
        $index % 23 === 7 => 0,
        $index % 9 === 4 => mt_rand(1, 8),
        default => mt_rand(12, 140),
    };
    $createdDays = mt_rand(20, 85);
    $updatedMinutes = mt_rand(60, $createdDays * 1440 - 60);
    $id = Db::insert(
        "INSERT INTO products (sku, name, slug, category_id, description, price, stock, status, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW() - INTERVAL $createdDays DAY, NOW() - INTERVAL $updatedMinutes MINUTE)",
        [$sku, $item['name'], ProductRepository::uniqueSlug($item['name']), $categoryIds[$item['cat']], $item['desc'], $item['price'], $stock, $index % 34 === 33 ? 'hidden' : 'active']
    );
    ProductRepository::addImage($id, ImageService::storeSample(DATABASE_DIR . '/seed-images/' . $item['image']), mb_substr($item['credit'] . ' (' . $item['license'] . ')', 0, 400), $item['source']);
    if ($index % 2 === 0) {
        $author = $staff[$index % count($staff)];
        Db::run("INSERT INTO activity_logs (user_id, username, action, entity, entity_id, detail, ip, created_at) VALUES (?, ?, 'create', 'product', ?, ?, '127.0.0.1', NOW() - INTERVAL $createdDays DAY)", [$userIds[$author], $author, $id, "Thêm sản phẩm $sku {$item['name']}"]);
    }
}
Cache::flush();
printf("Đã nạp %d danh mục, %d sản phẩm, %d tài khoản, %d dòng nhật ký.\n", count($categories), count($items), count($users), (int) Db::value('SELECT COUNT(*) FROM activity_logs'));
