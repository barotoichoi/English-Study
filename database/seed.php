<?php
require_once __DIR__ . '/csv.php';

// Only seed empty catalog tables; existing learner data is preserved.
foreach (['words', 'structures'] as $table) {
    if ((int)$pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn() === 0) {
        importCsvTable($pdo, $table);
    }
}
