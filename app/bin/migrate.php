<?php

declare(strict_types=1);

use Volta\Core\Database;

require dirname(__DIR__) . '/src/bootstrap.php';

$limit = $argv[1] ?? '999';
$pdo = Database::connect('root', env('DB_ROOT_PASSWORD'));
$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) PRIMARY KEY, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci');
$applied = $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$count = 0;
foreach (glob(DATABASE_DIR . '/migrations/*.sql') as $file) {
    $version = basename($file, '.sql');
    if (in_array($version, $applied, true) || substr($version, 0, 3) > $limit) {
        continue;
    }
    foreach (array_filter(array_map('trim', preg_split('/;\s*(\r?\n|$)/', (string) file_get_contents($file)))) as $statement) {
        $pdo->exec($statement);
    }
    $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)')->execute([$version]);
    echo "Đã áp dụng $version\n";
    $count++;
}
echo $count ? "Hoàn tất $count bản nâng cấp.\n" : "Cơ sở dữ liệu đã ở bản mới nhất.\n";
