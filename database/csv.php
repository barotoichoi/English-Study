<?php
function csvTableDefinitions(): array
{
    return [
        'words_en' => ['id', 'english', 'vietnamese', 'topic', 'example_en', 'example_vi', 'usage_note', 'synonyms', 'antonyms', 'word_forms', 'common_phrases'],
        'words_zh' => ['id', 'chinese', 'pinyin', 'vietnamese', 'topic', 'example_zh', 'usage_note', 'synonyms', 'antonyms', 'word_forms', 'common_phrases'],
        'structures' => ['id', 'title', 'pattern', 'meaning', 'example', 'topic'],
    ];
}

function importCsvTable(PDO $pdo, string $table): int
{
    $definitions = csvTableDefinitions();
    if (!isset($definitions[$table])) throw new InvalidArgumentException('Bảng CSV không hợp lệ.');
    $columns = $definitions[$table];
    $path = __DIR__ . '/data/' . $table . '.csv';
    $file = fopen($path, 'rb');
    if (!$file) throw new RuntimeException("Không mở được file $path");

    $header = fgetcsv($file, null, ',', '"', '\\');
    if (isset($header[0])) $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
    if ($header !== $columns) {
        fclose($file);
        throw new RuntimeException("Header của $table.csv không đúng: " . implode(',', $columns));
    }

    $withId = $pdo->prepare('INSERT INTO ' . $table . ' (' . implode(',', $columns) . ') VALUES (' . implode(',', array_fill(0, count($columns), '?')) . ') ON DUPLICATE KEY UPDATE ' . implode(',', array_map(fn($column) => "$column=VALUES($column)", array_slice($columns, 1))));
    $withoutIdColumns = array_slice($columns, 1);
    $withoutId = $pdo->prepare('INSERT INTO ' . $table . ' (' . implode(',', $withoutIdColumns) . ') VALUES (' . implode(',', array_fill(0, count($withoutIdColumns), '?')) . ')');

    $count = 0;
    $pdo->beginTransaction();
    try {
        while (($row = fgetcsv($file, null, ',', '"', '\\')) !== false) {
            if ($row === [null] || $row === []) continue;
            if (count($row) !== count($columns)) throw new RuntimeException('Số cột CSV không khớp ở ' . $table . '.csv, dòng ' . ($count + 2));
            if ($row[0] === '' || $row[0] === null) $withoutId->execute(array_slice($row, 1));
            elseif (ctype_digit((string)$row[0])) $withId->execute($row);
            else throw new RuntimeException('ID phải là số hoặc để trống ở ' . $table . '.csv, dòng ' . ($count + 2));
            $count++;
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        fclose($file);
        throw $error;
    }
    fclose($file);
    return $count;
}

function exportCsvTable(PDO $pdo, string $table): int
{
    $definitions = csvTableDefinitions();
    if (!isset($definitions[$table])) throw new InvalidArgumentException('Bảng CSV không hợp lệ.');
    $columns = $definitions[$table];
    $path = __DIR__ . '/data/' . $table . '.csv';
    $file = fopen($path, 'wb');
    if (!$file) throw new RuntimeException("Không ghi được file $path");
    fputcsv($file, $columns, ',', '"', '\\');
    $query = $pdo->query('SELECT ' . implode(',', $columns) . ' FROM ' . $table . ' ORDER BY id');
    $count = 0;
    while ($row = $query->fetch(PDO::FETCH_NUM)) {
        fputcsv($file, $row, ',', '"', '\\');
        $count++;
    }
    fclose($file);
    return $count;
}
