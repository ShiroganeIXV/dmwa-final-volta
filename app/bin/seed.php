<?php

declare(strict_types=1);

use Volta\Core\{Cache, Database as Db};
use Volta\Repositories\UserRepository;
use Volta\Services\SampleCatalog;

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

$staff = array_keys(array_filter(array_column($users, 2, 0), static fn ($role) => $role === 'staff'));
$result = SampleCatalog::load(array_intersect_key($userIds, array_flip($staff)));
Cache::flush();
printf("Đã nạp %d danh mục, %d sản phẩm, %d tài khoản, %d dòng nhật ký.\n", $result['categories'], $result['products'], count($users), (int) Db::value('SELECT COUNT(*) FROM activity_logs'));
