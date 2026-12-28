<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Chỉ chạy file này bằng PHP CLI.\n");
}

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/csv.php';

$mode = $argv[1] ?? '';
if (!in_array($mode, ['import', 'export', 'sync'], true)) {
    fwrite(STDERR, "Dùng: php database/sync.php import|export|sync\n");
    exit(1);
}

try {
    $pdo = db();
    foreach (array_keys(csvTableDefinitions()) as $table) {
        if ($mode === 'export') {
            $count = exportCsvTable($pdo, $table);
            echo "Database → $table.csv: $count dòng\n";
        } elseif ($mode === 'import') {
            $count = importCsvTable($pdo, $table);
            echo "$table.csv → database: $count dòng đã nhập/cập nhật\n";
        } else {
            $imported = importCsvTable($pdo, $table);
            $exported = exportCsvTable($pdo, $table);
            echo "$table: nhập/cập nhật $imported dòng, xuất $exported dòng\n";
        }
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Đồng bộ thất bại: ' . $error->getMessage() . "\n");
    exit(1);
}
