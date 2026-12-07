<?php

// Block execution from web browsers (CLI only)
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: This script can only be run from the command line.');
}

require_once __DIR__ . '/sudoku_generator.php';
require_once __DIR__ . '/db.php';

$totalToGenerate = 1000;
$startTime = microtime(true);

echo "Starting generation of {$totalToGenerate} Sudoku boards...\n";

// Wrap all 1,000 inserts in a single transaction so MariaDB doesn't flush to your SD card 1,000 separate times
$pdo = getDbConnection();
$pdo->beginTransaction();

try {
    for ($i = 1; $i <= $totalToGenerate; $i++) {
        $boardJson = generateSudokuBoard();
        saveSudokuBoard($boardJson);

        if ($i % 100 === 0) {
            echo "Generated and queued {$i} / {$totalToGenerate} boards...\n";
        }
    }

    $pdo->commit();
    $elapsed = round(microtime(true) - $startTime, 2);
    echo "Done! Saved {$totalToGenerate} boards to MariaDB in {$elapsed} seconds.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
    exit(1);
}
