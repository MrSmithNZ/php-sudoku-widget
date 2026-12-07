
<?php
require_once __DIR__ . '/sudoku_generator.php';
require_once __DIR__ . '/sudoku_puzzle.php';

$difficulty = $_GET['difficulty'] ?? 'medium';
if (!in_array($difficulty, ['easy', 'medium', 'hard'], true)) {
    $difficulty = 'medium';
}

// Generate directly in PHP memory—no database needed
$solutionJson = generateSudokuBoard();
$solutionHash = hash('sha256', $solutionJson);
$initialPuzzle = createPlayablePuzzle($solutionJson, $difficulty);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sudoku (No Database)</title>
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-rbsA2VBKQhggwzxH7pPCaAqO46MgnOM80zW1RWuH61DGLwZJEdK2Kadq2F9CUG65" crossorigin="anonymous">
    <style>
        #sudoku-widget { max-width: 480px; margin: 0 auto; }
        #sudoku-widget .sudoku-cell { aspect-ratio: 1 / 1; font-size: clamp(1rem, 3.5vw, 1.35rem); font-weight: 700; user-select: none; }
        #sudoku-widget .sudoku-given { background-color: #f8f9fa; color: #212529; }
        #sudoku-widget .sudoku-input { width: 100%; height: 100%; border: 0; text-align: center; font-size: clamp(1rem, 3.5vw, 1.35rem); font-weight: 600; color: #0d6efd; background-color: #fff; padding: 0; }
        #sudoku-widget .sudoku-input:focus { outline: none; background-color: #e7f1ff; }
    </style>
</head>
<body class="bg-light">
    <div class="container py-4">
        <div id="sudoku-widget" class="card shadow-sm">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-bold">Sudoku</span>
                <form method="get" class="d-flex align-items-center gap-2 mb-0">
                    <select name="difficulty" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        <option value="easy" <?= $difficulty === 'easy' ? 'selected' : '' ?>>Easy</option>
                        <option value="medium" <?= $difficulty === 'medium' ? 'selected' : '' ?>>Medium</option>
                        <option value="hard" <?= $difficulty === 'hard' ? 'selected' : '' ?>>Hard</option>
                    </select>
                    <button type="submit" class="btn btn-outline-secondary btn-sm">New</button>
                </form>
            </div>

            <div class="card-body p-2 p-sm-3">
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
                                                        <input type="text" inputmode="numeric" maxlength="1" class="sudoku-input" data-cell="<?= "$GameLine-$GameGrid-$innerRow-$innerCol" ?>">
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
    </div>

    <script>
    (() => {
        const expectedHash = <?= json_encode($solutionHash, JSON_THROW_ON_ERROR) ?>;
        const widget = document.getElementById('sudoku-widget');
        const statusEl = document.getElementById('sudoku-status');

        widget.querySelectorAll('.sudoku-input').forEach(input => {
            input.addEventListener('input', () => {
                input.value = input.value.replace(/[^1-9]/g, '');
                statusEl.className = 'alert mt-3 mb-0 d-none';
            });
        });

        document.getElementById('sudoku-clear-btn').addEventListener('click', () => {
            widget.querySelectorAll('.sudoku-input').forEach(input => input.value = '');
            statusEl.className = 'alert mt-3 mb-0 d-none';
        });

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

        async function sha256Hex(text) {
            if (window.crypto && window.crypto.subtle) {
                const bytes = new TextEncoder().encode(text);
                const hashBuffer = await crypto.subtle.digest('SHA-256', bytes);
                return Array.from(new Uint8Array(hashBuffer)).map(b => b.toString(16).padStart(2, '0')).join('');
            }
            const K = [0x428a2f98,0x71374491,0xb5c0fbcf,0xe9b5dba5,0x3956c25b,0x59f111f1,0x923f82a4,0xab1c5ed5,0xd807aa98,0x12835b01,0x243185be,0x550c7dc3,0x72be5d74,0x80deb1fe,0x9bdc06a7,0xc19bf174,0xe49b69c1,0xefbe4786,0x0fc19dc6,0x240ca1cc,0x2de92c6f,0x4a7484aa,0x5cb0a9dc,0x76f988da,0x983e5152,0xa831c66d,0xb00327c8,0xbf597fc7,0xc6e00bf3,0xd5a79147,0x06ca6351,0x14292967,0x27b70a85,0x2e1b2138,0x4d2c6dfc,0x53380d13,0x650a7354,0x766a0abb,0x81c2c92e,0x92722c85,0xa2bfe8a1,0xa81a664b,0xc24b8b70,0xc76c51a3,0xd192e819,0xd6990624,0xf40e3585,0x106aa070,0x19a4c116,0x1e376c08,0x2748774c,0x34b0bcb5,0x391c0cb3,0x4ed8aa4a,0x5b9cca4f,0x682e6ff3,0x748f82ee,0x78a5636f,0x84c87814,0x8cc70208,0x90befffa,0xa4506ceb,0xbef9a3f7,0xc67178f2];
            const H = [0x6a09e667,0xbb67ae85,0x3c6ef372,0xa54ff53a,0x510e527f,0x9b05688c,0x1f83d9ab,0x5be0cd19];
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
                for (let t = 0; t < 16; t++) W[t] = view.getUint32(i + t * 4, false);
                for (let t = 16; t < 64; t++) {
                    const s0 = rrot(W[t-15], 7) ^ rrot(W[t-15], 18) ^ (W[t-15] >>> 3);
                    const s1 = rrot(W[t-2], 17) ^ rrot(W[t-2], 19) ^ (W[t-2] >>> 10);
                    W[t] = (W[t-16] + s0 + W[t-7] + s1) >>> 0;
                }
                let [a,b,c,d,e,f,g,h] = H;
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
                H[0]=(H[0]+a)>>>0; H[1]=(H[1]+b)>>>0; H[2]=(H[2]+c)>>>0; H[3]=(H[3]+d)>>>0;
                H[4]=(H[4]+e)>>>0; H[5]=(H[5]+f)>>>0; H[6]=(H[6]+g)>>>0; H[7]=(H[7]+h)>>>0;
            }
            return H.map(v => v.toString(16).padStart(8, '0')).join('');
        }

        document.getElementById('sudoku-check-btn').addEventListener('click', async () => {
            const currentBoard = readBoardFromDom();
            if (currentBoard.flat(3).includes(null)) {
				
				statusEl.className = 'alert alert-warning mt-3 mb-0';
			statusEl.textContent = 'Some squares are still empty—fill in all 81 squares first.';
			return;
			}

		const currentHash = await sha256Hex(JSON.stringify(currentBoard));
				if (currentHash === expectedHash) {
				statusEl.className = 'alert alert-success mt-3 mb-0';
				statusEl.textContent = 'Solved! Every number is in the right place.';
				} else {
				statusEl.className = 'alert alert-danger mt-3 mb-0';
				statusEl.textContent = 'Not quite right—double-check your rows, columns, and 3x3 boxes.';
				}
		});
		})();
		
		</script>
		  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-kenU1KFdBIe4zVF0s0G1M5b4hcpxyD9F7jL+jjXkk+Q2h455rYXK/7HAuoJl+0I4" crossorigin="anonymous"></script>

		</body>
		</html>
		
		
