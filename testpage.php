<?php
require_once __DIR__ . '/sudoku_generator.php';
require_once __DIR__ . '/db.php';

function renderBoard(string $boardJson): void {
    $board = json_decode($boardJson, true, 512, JSON_THROW_ON_ERROR);

    echo '<div class="container my-4" style="max-width: 540px;">';
    echo '  <div class="border border-3 border-dark">';

    foreach ($board as $GameLine) {
        echo '    <div class="row g-0">';

        foreach ($GameLine as $GameGrid) {
            echo '      <div class="col-4 border border-2 border-dark">';

            foreach ($GameGrid as $innerRow) {
                echo '        <div class="row g-0">';

                foreach ($innerRow as $cellValue) {
                    echo '          <div class="col-4 border border-secondary-subtle d-flex align-items-center justify-content-center fw-bold fs-5" style="aspect-ratio: 1 / 1;">';
                    echo              htmlspecialchars((string)$cellValue);
                    echo '          </div>';
                }

                echo '        </div>';
            }

            echo '      </div>';
        }

        echo '    </div>';
    }

    echo '  </div>';
    echo '</div>';
}

$gameBoardJson = generateSudokuBoard();
$savedId = saveSudokuBoard($gameBoardJson);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sudoku</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
</head>
<body>
    <div class="container my-3" style="max-width: 540px;">
        <div class="d-flex justify-content-between align-items-center">
            <h1 class="mb-0">Sudoku</h1>
            <span class="badge bg-success">Saved as ID #<?= htmlspecialchars((string)$savedId) ?></span>
        </div>
    </div>

    <?php renderBoard($gameBoardJson); ?>

    <hr>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>
</body>
</html>
