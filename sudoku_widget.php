<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/sudoku_generator.php';
require_once __DIR__ . '/sudoku_puzzle.php';

$initialDifficulty = 'medium';
$row = getRandomSudokuBoard();

if ($row === null) {
    $newJson = generateSudokuBoard();
    saveSudokuBoard($newJson);
    $row = getRandomSudokuBoard();
}

$initialPuzzle = createPlayablePuzzle($row['solution_json'], $initialDifficulty);
$initialPayload = [
    'id'           => (int)$row['id'],
    'difficulty'   => $initialDifficulty,
    'puzzle'       => $initialPuzzle,
    'solutionHash' => $row['solution_hash'],
];
?>

<style>
    #sudoku-widget {
        max-width: 480px;
        margin: 0 auto;
    }
    #sudoku-widget .sudoku-cell {
        aspect-ratio: 1 / 1;
        font-size: clamp(1rem, 3.5vw, 1.35rem);
        font-weight: 700;
        user-select: none;
    }
    #sudoku-widget .sudoku-given {
        background-color: #f8f9fa;
        color: #212529;
    }
    #sudoku-widget .sudoku-input {
        width: 100%;
        height: 100%;
        border: 0;
        text-align: center;
        font-size: clamp(1rem, 3.5vw, 1.35rem);
        font-weight: 600;
        color: #0d6efd;
        background-color: #ffffff;
        padding: 0;
    }
    #sudoku-widget .sudoku-input:focus {
        outline: none;
        background-color: #e7f1ff;
    }
</style>

<div id="sudoku-widget" class="card shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <span class="fw-bold">Sudoku</span>
            <small class="text-muted ms-1" id="sudoku-board-id">#<?= (int)$initialPayload['id'] ?></small>
        </div>

        <div class="d-flex align-items-center gap-2">
            <select id="sudoku-difficulty" class="form-select form-select-sm" style="width: auto;" aria-label="Difficulty">
                <option value="easy">Easy</option>
                <option value="medium" selected>Medium</option>
                <option value="hard">Hard</option>
            </select>
            <button id="sudoku-new-btn" type="button" class="btn btn-outline-secondary btn-sm">New</button>
        </div>
    </div>

    <div class="card-body p-2 p-sm-3">
        <!-- 9x9 Sudoku Grid -->
        <div id="sudoku-grid" class="border border-3 border-dark">
            <?php for ($GameLine = 0; $GameLine < 3; $GameLine++): ?>
                <div class="row g-0">
                    <?php for ($GameGrid = 0; $GameGrid < 3; $GameGrid++): ?>
                        <div class="col-4 border border-2 border-dark">
                            <?php for ($innerRow = 0; $innerRow < 3; $innerRow++): ?>
                                <div class="row g-0">
                                    <?php for ($innerCol = 0; $innerCol < 3; $innerCol++): ?>
                                        <?php $val = $initialPuzzle[$GameLine][$GameGrid][$innerRow][$innerCol]; ?>
                                        <div class="col-4 border border-secondary-subtle d-flex align-items-center justify-content-center sudoku-cell <?= $val !== null ? 'sudoku-given' : '' ?>">
                                            <?php if ($val !== null): ?>
                                                <span data-cell="<?= "$GameLine-$GameGrid-$innerRow-$innerCol" ?>"><?= (int)$val ?></span>
                                            <?php else: ?>
                                                <input
                                                    type="text"
                                                    inputmode="numeric"
                                                    maxlength="1"
                                                    class="sudoku-input"
                                                    aria-label="Row <?= $GameLine * 3 + $innerRow + 1 ?>, Column <?= $GameGrid * 3 + $innerCol + 1 ?>"
                                                    data-cell="<?= "$GameLine-$GameGrid-$innerRow-$innerCol" ?>"
                                                >
                                            <?php endif; ?>
                                        </div>
                                    <?php endfor; ?>
                                </div>
                            <?php endfor; ?>
                        </div>
                    <?php endfor; ?>
                </div>
            <?php endfor; ?>
        </div>

        <div class="d-flex gap-2 mt-3">
            <button id="sudoku-check-btn" type="button" class="btn btn-primary flex-grow-1">Check Solution</button>
            <button id="sudoku-clear-btn" type="button" class="btn btn-outline-danger">Clear</button>
        </div>

        <div id="sudoku-status" class="alert mt-3 mb-0 d-none" role="alert"></div>
    </div>
</div>


<script>
(() => {
    let expectedHash = <?= json_encode($initialPayload['solutionHash'], JSON_THROW_ON_ERROR) ?>;

    const widget = document.getElementById('sudoku-widget');
    const gridEl = document.getElementById('sudoku-grid');
    const boardIdEl = document.getElementById('sudoku-board-id');
    const difficultyEl = document.getElementById('sudoku-difficulty');
    const newBtn = document.getElementById('sudoku-new-btn');
    const checkBtn = document.getElementById('sudoku-check-btn');
    const clearBtn = document.getElementById('sudoku-clear-btn');
    const statusEl = document.getElementById('sudoku-status');

    function showStatus(type, message) {
        statusEl.className = `alert alert-${type} mt-3 mb-0`;
        statusEl.textContent = message;
    }

    function hideStatus() {
        statusEl.className = 'alert mt-3 mb-0 d-none';
        statusEl.textContent = '';
    }

    // Bind digit-only filter to all playable inputs
    function bindInputs() {
        widget.querySelectorAll('.sudoku-input').forEach(input => {
            input.addEventListener('input', () => {
                input.value = input.value.replace(/[^1-9]/g, '');
                hideStatus();
            });
        });
    }

    // Render a newly fetched puzzle payload into the existing grid container
    function renderPuzzle(data) {
        expectedHash = data.solutionHash;
        boardIdEl.textContent = `#${data.id}`;
        hideStatus();

        let html = '';
        for (let GameLine = 0; GameLine < 3; GameLine++) {
            html += '<div class="row g-0">';
            for (let GameGrid = 0; GameGrid < 3; GameGrid++) {
                html += '<div class="col-4 border border-2 border-dark">';
                for (let innerRow = 0; innerRow < 3; innerRow++) {
                    html += '<div class="row g-0">';
                    for (let innerCol = 0; innerCol < 3; innerCol++) {
                        const val = data.puzzle[GameLine][GameGrid][innerRow][innerCol];
                        const coord = `${GameLine}-${GameGrid}-${innerRow}-${innerCol}`;
                        if (val !== null) {
                            html += `<div class="col-4 border border-secondary-subtle d-flex align-items-center justify-content-center sudoku-cell sudoku-given">`;
                            html += `<span data-cell="${coord}">${val}</span>`;
                            html += `</div>`;
                        } else {
                            html += `<div class="col-4 border border-secondary-subtle d-flex align-items-center justify-content-center sudoku-cell">`;
                            html += `<input type="text" inputmode="numeric" maxlength="1" class="sudoku-input" data-cell="${coord}">`;
                            html += `</div>`;
                        }
                    }
                    html += '</div>';
                }
                html += '</div>';
            }
            html += '</div>';
        }

        gridEl.innerHTML = html;
        bindInputs();
    }

    // Rebuild the exact 4D array structure from the DOM
    function readBoardFromDom() {
        const board = [];
        for (let GameLine = 0; GameLine < 3; GameLine++) {
            board[GameLine] = [];
            for (let GameGrid = 0; GameGrid < 3; GameGrid++) {
                board[GameLine][GameGrid] = [];
                for (let innerRow = 0; innerRow < 3; innerRow++) {
                    board[GameLine][GameGrid][innerRow] = [];
                    for (let innerCol = 0; innerCol < 3; innerCol++) {
                        const el = widget.querySelector(`[data-cell="${GameLine}-${GameGrid}-${innerRow}-${innerCol}"]`);
                        const raw = el.tagName === 'INPUT' ? el.value : el.textContent;
                        const num = parseInt(raw, 10);
                        board[GameLine][GameGrid][innerRow][innerCol] = Number.isNaN(num) ? null : num;
                    }
                }
            }
        }
        return board;
    }

    // SHA-256 helper with pure-JS fallback so it works on plain HTTP (local Pi IP) as well as HTTPS
    async function sha256Hex(text) {
        if (window.crypto && window.crypto.subtle) {
            const bytes = new TextEncoder().encode(text);
            const hashBuffer = await crypto.subtle.digest('SHA-256', bytes);
            return Array.from(new Uint8Array(hashBuffer))
                .map(b => b.toString(16).padStart(2, '0'))
                .join('');
        }

        // Pure-JS SHA-256 fallback for non-HTTPS local LAN testing
        const K = [
            0x428a2f98, 0x71374491, 0xb5c0fbcf, 0xe9b5dba5, 0x3956c25b, 0x59f111f1, 0x923f82a4, 0xab1c5ed5,
            0xd807aa98, 0x12835b01, 0x243185be, 0x550c7dc3, 0x72be5d74, 0x80deb1fe, 0x9bdc06a7, 0xc19bf174,
            0xe49b69c1, 0xefbe4786, 0x0fc19dc6, 0x240ca1cc, 0x2de92c6f, 0x4a7484aa, 0x5cb0a9dc, 0x76f988da,
            0x983e5152, 0xa831c66d, 0xb00327c8, 0xbf597fc7, 0xc6e00bf3, 0xd5a79147, 0x06ca6351, 0x14292967,
            0x27b70a85, 0x2e1b2138, 0x4d2c6dfc, 0x53380d13, 0x650a7354, 0x766a0abb, 0x81c2c92e, 0x92722c85,
            0xa2bfe8a1, 0xa81a664b, 0xc24b8b70, 0xc76c51a3, 0xd192e819, 0xd6990624, 0xf40e3585, 0x106aa070,
            0x19a4c116, 0x1e376c08, 0x2748774c, 0x34b0bcb5, 0x391c0cb3, 0x4ed8aa4a, 0x5b9cca4f, 0x682e6ff3,
            0x748f82ee, 0x78a5636f, 0x84c87814, 0x8cc70208, 0x90befffa, 0xa4506ceb, 0xbef9a3f7, 0xc67178f2
        ];
        const H = [0x6a09e667, 0xbb67ae85, 0x3c6ef372, 0xa54ff53a, 0x510e527f, 0x9b05688c, 0x1f83d9ab, 0x5be0cd19];
        const bytes = new TextEncoder().encode(text);
        const bitLen = bytes.length * 8;
        const padLen = (((bytes.length + 8) >> 6) + 1) * 64;
        const buf = new Uint8Array(padLen);
        buf.set(bytes);
        buf[bytes.length] = 0x80;
        const view = new DataView(buf.buffer);
        view.setUint32(padLen - 4, bitLen >>> 0, false);
        view.setUint32(padLen - 8, Math.floor(bitLen / 0x100000000), false);
        const rrot = (x, n) => (x >>> n) | (x << (32 - n));
        const W = new Uint32Array(64);

        for (let i = 0; i < padLen; i += 64) {
            for (let t = 0; t < 16; t++) {
                W[t] = view.getUint32(i + t * 4, false);
            }
            for (let t = 16; t < 64; t++) {
                const s0 = rrot(W[t - 15], 7) ^ rrot(W[t - 15], 18) ^ (W[t - 15] >>> 3);
                const s1 = rrot(W[t - 2], 17) ^ rrot(W[t - 2], 19) ^ (W[t - 2] >>> 10);
                W[t] = (W[t - 16] + s0 + W[t - 7] + s1) >>> 0;
            }
            let [a, b, c, d, e, f, g, h] = H;
            for (let t = 0; t < 64; t++) {
                const S1 = rrot(e, 6) ^ rrot(e, 11) ^ rrot(e, 25);
                const ch = (e & f) ^ (~e & g);
                const temp1 = (h + S1 + ch + K[t] + W[t]) >>> 0;
                const S0 = rrot(a, 2) ^ rrot(a, 13) ^ rrot(a, 22);
                const maj = (a & b) ^ (a & c) ^ (b & c);
                const temp2 = (S0 + maj) >>> 0;
                h = g; g = f; f = e; e = (d + temp1) >>> 0;
                d = c; c = b; b = a; a = (temp1 + temp2) >>> 0;
            }
            H[0] = (H[0] + a) >>> 0;
            H[1] = (H[1] + b) >>> 0;
            H[2] = (H[2] + c) >>> 0;
            H[3] = (H[3] + d) >>> 0;
            H[4] = (H[4] + e) >>> 0;
            H[5] = (H[5] + f) >>> 0;
            H[6] = (H[6] + g) >>> 0;
            H[7] = (H[7] + h) >>> 0;
        }
        return H.map(v => v.toString(16).padStart(8, '0')).join('');
    }

    async function loadNewPuzzle() {
        newBtn.disabled = true;
        try {
            const diff = encodeURIComponent(difficultyEl.value);
            const res = await fetch(`sudoku_api.php?difficulty=${diff}`);
            if (!res.ok) throw new Error('Failed to load puzzle');
            const data = await res.json();
            renderPuzzle(data);
        } catch (err) {
            showStatus('danger', 'Could not load a new puzzle. Please try again.');
        } finally {
            newBtn.disabled = false;
        }
    }

    newBtn.addEventListener('click', loadNewPuzzle);
    difficultyEl.addEventListener('change', loadNewPuzzle);

    clearBtn.addEventListener('click', () => {
        widget.querySelectorAll('.sudoku-input').forEach(input => input.value = '');
        hideStatus();
    });

    checkBtn.addEventListener('click', async () => {
        const currentBoard = readBoardFromDom();
        if (currentBoard.flat(3).includes(null)) {
            showStatus('warning', 'Some squares are still empty—fill in all 81 squares first.');
            return;
        }

        const currentHash = await sha256Hex(JSON.stringify(currentBoard));
        if (currentHash === expectedHash) {
            showStatus('success', 'Solved! Every number is in the right place.');
        } else {
            showStatus('danger', 'Not quite right—double-check your rows, columns, and 3x3 boxes.');
        }
    });

    bindInputs();
})();
</script>
