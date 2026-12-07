
<?php

if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Replaces random cells with null based on difficulty ('easy', 'medium', 'hard').
 */
function createPlayablePuzzle(string $solutionJson, string $difficulty = 'medium'): array {
    $board = json_decode($solutionJson, true, 512, JSON_THROW_ON_ERROR);

    $blanksByDifficulty = [
        'easy'   => 32,
        'medium' => 42,
        'hard'   => 52,
    ];

    $cellsToHide = $blanksByDifficulty[$difficulty] ?? 42;

    $coords = [];
    for ($GameLine = 0; $GameLine < 3; $GameLine++) {
        for ($GameGrid = 0; $GameGrid < 3; $GameGrid++) {
            for ($innerRow = 0; $innerRow < 3; $innerRow++) {
                for ($innerCol = 0; $innerCol < 3; $innerCol++) {
                    $coords[] = [$GameLine, $GameGrid, $innerRow, $innerCol];
                }
            }
        }
    }

    $hiddenKeys = array_rand($coords, $cellsToHide);
    foreach ((array)$hiddenKeys as $key) {
        [$GameLine, $GameGrid, $innerRow, $innerCol] = $coords[$key];
        $board[$GameLine][$GameGrid][$innerRow][$innerCol] = null;
    }

    return $board;
}
