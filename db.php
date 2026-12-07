<?php

// Block direct HTTP requests to db.php
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Creates and returns a reusable PDO connection.
 */
function getDbConnection(): PDO {
    static $pdo = null;

    if ($pdo === null) {

		// For testing (same folder as db.php):
		$config = require __DIR__ . '/sudoku_config.php';

		// For production (one folder above web root):
		// $config = require dirname(__DIR__) . '/sudoku_config.php';

        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['name'],
            $config['charset']
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, $config['user'], $config['pass'], $options);
        } catch (PDOException $e) {
            error_log('Sudoku DB Connection Error: ' . $e->getMessage());
            throw new RuntimeException('Database service is temporarily unavailable.');
        }
    }

    return $pdo;
}

/**
 * Inserts a JSON Sudoku board into the database and returns the new row ID.
 */
function saveSudokuBoard(string $solutionJson): int {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare('INSERT INTO sudoku_boards (solution_json) VALUES (:solution_json)');
    $stmt->execute([':solution_json' => $solutionJson]);

    return (int)$pdo->lastInsertId();
}

/**
 * Fetches a random Sudoku board record (id, solution_json, solution_hash).
 * Returns null if the table is empty.
 */
function getRandomSudokuBoard(): ?array {
    $pdo = getDbConnection();

    $bounds = $pdo->query('SELECT MIN(id) AS min_id, MAX(id) AS max_id FROM sudoku_boards')->fetch();

    if (!$bounds || $bounds['min_id'] === null) {
        return null;
    }

    $randomId = random_int((int)$bounds['min_id'], (int)$bounds['max_id']);

    $stmt = $pdo->prepare(
        'SELECT id, solution_json, solution_hash 
         FROM sudoku_boards 
         WHERE id >= :random_id 
         ORDER BY id ASC 
         LIMIT 1'
    );
    $stmt->execute([':random_id' => $randomId]);
    $row = $stmt->fetch();

    return $row ?: null;
}
