
<?php

function initGrid(): array {
    $innerGrid = array_fill(0, 3, array_fill(0, 3, '?'));
    return array_fill(0, 3, array_fill(0, 3, $innerGrid));
}

function fillTopLeftGrid(array &$board): void {
    $usedNumbers = [];

    for ($row = 0; $row < 3; $row++) {
        for ($col = 0; $col < 3; $col++) {
            do {
                $num = random_int(1, 9);
            } while (in_array($num, $usedNumbers, true));

            $usedNumbers[] = $num;
            $board[0][0][$row][$col] = $num;
        }
    }
}

function fillTopCenterGrid(array &$board): void {
    do {
        $usedNumbers = [];
        $attempts = 0;
        $locked = false;

        for ($row = 0; $row < 3; $row++) {
            $topLeftRow = $board[0][0][$row];

            for ($col = 0; $col < 3; $col++) {
                do {
                    $num = random_int(1, 9);
                    $attempts++;

                    if ($attempts > 50) {
                        $locked = true;
                        break 3;
                    }
                } while (
                    in_array($num, $usedNumbers, true) ||
                    in_array($num, $topLeftRow, true)
                );

                $usedNumbers[] = $num;
                $board[0][1][$row][$col] = $num;
            }
        }
    } while ($locked);
}

function fillTopRightGrid(array &$board): void {
    do {
        $usedNumbers = [];
        $attempts = 0;
        $locked = false;

        for ($row = 0; $row < 3; $row++) {
            $topLeftRow = $board[0][0][$row];
            $topCenterRow = $board[0][1][$row];

            for ($col = 0; $col < 3; $col++) {
                do {
                    $num = random_int(1, 9);
                    $attempts++;

                    if ($attempts > 50) {
                        $locked = true;
                        break 3;
                    }
                } while (
                    in_array($num, $usedNumbers, true) ||
                    in_array($num, $topLeftRow, true) ||
                    in_array($num, $topCenterRow, true)
                );

                $usedNumbers[] = $num;
                $board[0][2][$row][$col] = $num;
            }
        }
    } while ($locked);
}

function fillCenterLeftGrid(array &$board): void {
    do {
        $usedNumbers = [];
        $attempts = 0;
        $locked = false;

        for ($row = 0; $row < 3; $row++) {
            for ($col = 0; $col < 3; $col++) {
                $topLeftCol = [
                    $board[0][0][0][$col],
                    $board[0][0][1][$col],
                    $board[0][0][2][$col],
                ];

                do {
                    $num = random_int(1, 9);
                    $attempts++;

                    if ($attempts > 50) {
                        $locked = true;
                        break 3;
                    }
                } while (
                    in_array($num, $usedNumbers, true) ||
                    in_array($num, $topLeftCol, true)
                );

                $usedNumbers[] = $num;
                $board[1][0][$row][$col] = $num;
            }
        }
    } while ($locked);
}

function fillBottomLeftGrid(array &$board): void {
    do {
        $usedNumbers = [];
        $attempts = 0;
        $locked = false;

        for ($row = 0; $row < 3; $row++) {
            for ($col = 0; $col < 3; $col++) {
                $topLeftCol = [
                    $board[0][0][0][$col],
                    $board[0][0][1][$col],
                    $board[0][0][2][$col],
                ];
                $centerLeftCol = [
                    $board[1][0][0][$col],
                    $board[1][0][1][$col],
                    $board[1][0][2][$col],
                ];

                do {
                    $num = random_int(1, 9);
                    $attempts++;

                    if ($attempts > 50) {
                        $locked = true;
                        break 3;
                    }
                } while (
                    in_array($num, $usedNumbers, true) ||
                    in_array($num, $topLeftCol, true) ||
                    in_array($num, $centerLeftCol, true)
                );

                $usedNumbers[] = $num;
                $board[2][0][$row][$col] = $num;
            }
        }
    } while ($locked);
}

function fillCenterGrid(array &$board): bool {
    $gridRetries = 0;

    do {
        $usedNumbers = [];
        $attempts = 0;
        $locked = false;

        for ($row = 0; $row < 3; $row++) {
            $centerLeftRow = $board[1][0][$row];

            for ($col = 0; $col < 3; $col++) {
                $topCenterCol = [
                    $board[0][1][0][$col],
                    $board[0][1][1][$col],
                    $board[0][1][2][$col],
                ];

                do {
                    $num = random_int(1, 9);
                    $attempts++;

                    if ($attempts > 50) {
                        $locked = true;
                        $gridRetries++;

                        if ($gridRetries > 25) {
                            return false;
                        }

                        break 3;
                    }
                } while (
                    in_array($num, $usedNumbers, true) ||
                    in_array($num, $centerLeftRow, true) ||
                    in_array($num, $topCenterCol, true)
                );

                $usedNumbers[] = $num;
                $board[1][1][$row][$col] = $num;
            }
        }
    } while ($locked);

    return true;
}

function fillCenterRightGrid(array &$board): bool {
    $gridRetries = 0;

    do {
        $usedNumbers = [];
        $attempts = 0;
        $locked = false;

        for ($row = 0; $row < 3; $row++) {
            $centerLeftRow = $board[1][0][$row];
            $centerRow = $board[1][1][$row];

            for ($col = 0; $col < 3; $col++) {
                $topRightCol = [
                    $board[0][2][0][$col],
                    $board[0][2][1][$col],
                    $board[0][2][2][$col],
                ];

                do {
                    $num = random_int(1, 9);
                    $attempts++;

                    if ($attempts > 50) {
                        $locked = true;
                        $gridRetries++;

                        if ($gridRetries > 25) {
                            return false;
                        }

                        break 3;
                    }
                } while (
                    in_array($num, $usedNumbers, true) ||
                    in_array($num, $centerLeftRow, true) ||
                    in_array($num, $centerRow, true) ||
                    in_array($num, $topRightCol, true)
                );

                $usedNumbers[] = $num;
                $board[1][2][$row][$col] = $num;
            }
        }
    } while ($locked);

    return true;
}

function fillBottomCenterGrid(array &$board): bool {
    $gridRetries = 0;

    do {
        $usedNumbers = [];
        $attempts = 0;
        $locked = false;

        for ($row = 0; $row < 3; $row++) {
            $bottomLeftRow = $board[2][0][$row];

            for ($col = 0; $col < 3; $col++) {
                $topCenterCol = [
                    $board[0][1][0][$col],
                    $board[0][1][1][$col],
                    $board[0][1][2][$col],
                ];
                $centerCol = [
                    $board[1][1][0][$col],
                    $board[1][1][1][$col],
                    $board[1][1][2][$col],
                ];

                do {
                    $num = random_int(1, 9);
                    $attempts++;

                    if ($attempts > 50) {
                        $locked = true;
                        $gridRetries++;

                        if ($gridRetries > 25) {
                            return false;
                        }

                        break 3;
                    }
                } while (
                    in_array($num, $usedNumbers, true) ||
                    in_array($num, $bottomLeftRow, true) ||
                    in_array($num, $topCenterCol, true) ||
                    in_array($num, $centerCol, true)
                );

                $usedNumbers[] = $num;
                $board[2][1][$row][$col] = $num;
            }
        }
    } while ($locked);

    return true;
}

function fillBottomRightGrid(array &$board): bool {
    $gridRetries = 0;

    do {
        $usedNumbers = [];
        $attempts = 0;
        $locked = false;

        for ($row = 0; $row < 3; $row++) {
            $bottomLeftRow = $board[2][0][$row];
            $bottomCenterRow = $board[2][1][$row];

            for ($col = 0; $col < 3; $col++) {
                $topRightCol = [
                    $board[0][2][0][$col],
                    $board[0][2][1][$col],
                    $board[0][2][2][$col],
                ];
                $centerRightCol = [
                    $board[1][2][0][$col],
                    $board[1][2][1][$col],
                    $board[1][2][2][$col],
                ];

                do {
                    $num = random_int(1, 9);
                    $attempts++;

                    if ($attempts > 50) {
                        $locked = true;
                        $gridRetries++;

                        if ($gridRetries > 25) {
                            return false;
                        }

                        break 3;
                    }
                } while (
                    in_array($num, $usedNumbers, true) ||
                    in_array($num, $bottomLeftRow, true) ||
                    in_array($num, $bottomCenterRow, true) ||
                    in_array($num, $topRightCol, true) ||
                    in_array($num, $centerRightCol, true)
                );

                $usedNumbers[] = $num;
                
                $board[2][2][$row][$col] = $num;
}
}
} while ($locked);

return true;
}

function generateSudokuBoard(): string {
    do {
        $board = initGrid();
        fillTopLeftGrid($board);
        fillTopCenterGrid($board);
        fillTopRightGrid($board);
        fillCenterLeftGrid($board);
        fillBottomLeftGrid($board);

        $boardComplete =
            fillCenterGrid($board) &&
            fillCenterRightGrid($board) &&
            fillBottomCenterGrid($board) &&
            fillBottomRightGrid($board);
    } while (!$boardComplete);

    return json_encode($board, JSON_THROW_ON_ERROR);
}



