<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/sudoku_generator.php';
require_once __DIR__ . '/sudoku_puzzle.php';

header('Content-Type: application/json; charset=utf-8');

$difficulty = $_GET['difficulty'] ?? 'medium';
if (!in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
    $difficulty = 'medium';
}

$row = getRandomSudokuBoard();
if ($row === null) {
    $newJson = generateSudokuBoard();
    saveSudokuBoard($newJson);
    $row = getRandomSudokuBoard();
}

$puzzle = createPlayablePuzzle($row['solution_json'], $difficulty);

echo json_encode([
    'id'           => (int)$row['id'],
    'difficulty'   => $difficulty,
    'puzzle'       => $puzzle,
    'solutionHash' => $row['solution_hash'],
], JSON_THROW_ON_ERROR);
