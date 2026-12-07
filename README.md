# PHP & MariaDB Sudoku Generator and Embeddable Widget

A lightweight, self-hosted Sudoku generator and playable Bootstrap 5 web component built with PHP, MariaDB/MySQL, and vanilla JavaScript. Designed to run efficiently on low-power hardware such as a Raspberry Pi.

![Sudoku Widget Screenshot](images/Screenshot.png)

## Features

- **Custom 4D Grid Generator (`sudoku_generator.php`):** Generates valid 9×9 Sudoku solutions structured as a 3×3 outer grid of 3×3 sub-grids (`$board[outerRow][outerCol][innerRow][innerCol]`), complete with dead-end detection and retry guards.
- **Database Persistence (`db.php`):** Stores completed boards as compact JSON in MariaDB/MySQL alongside a generated SHA-256 fingerprint (`solution_hash`) and uses fast primary-key range lookups (`MIN(id)` to `MAX(id)`) instead of slow `ORDER BY RAND()` queries.
- **CLI Batch Seeder (`seed_boards.php`):** Command-line-only script (`PHP_SAPI === 'cli'`) that generates and inserts 1,000 boards inside a single database transaction to minimize SD card wear.
- **Client-Side SHA-256 Solution Verification:** Validates completed puzzles directly in the browser by hashing the player's board and comparing it against `solution_hash`—no extra server round-trips and no full solution exposed in the HTML source. Includes a pure-JS SHA-256 fallback for local `http://` LAN environments.
- **Drop-In Webpage Component (`sudoku_widget.php`):** Scoped styles and JavaScript allow you to embed the playable puzzle (with Easy, Medium, and Hard difficulty presets) into any existing Bootstrap 5 webpage.

---

## Project Structure

```text
├── sudoku_config.php      # Database credentials (move outside web root in production)
├── db.php                 # Reusable PDO connection, insert, and fast random fetch functions
├── sudoku_generator.php   # Core 4D Sudoku board generation logic (returns JSON)
├── sudoku_puzzle.php      # Difficulty masking helper (hides cells to create playable puzzles)
├── sudoku_api.php         # JSON endpoint for loading new puzzles without page reloads
├── sudoku_widget.php      # Self-contained Bootstrap 5 + JS Sudoku component
├── play.php               # Host page demonstrating the playable Sudoku widget WITH a Database
└── play_nodb.php          # Host page demonstrating the playable Sudoku widget WITHOUT a Database
├── testpage.php           # Development page that generates and saves a board on refresh
└── seed_boards.php        # CLI-only batch script to pre-populate 1,000 boards
```

---

## Requirements

- **PHP** 8.0+ with `pdo_mysql` and `json` extensions enabled
- **MariaDB** 10.2+ or **MySQL** 5.7+ (with generated column & `JSON` support)
- **Bootstrap** 5.2+ (included via CDN in `play.php` and `testpage.php`)

---

## Installation & Setup

### 1. Create the Database Table
Run the following SQL in MariaDB/MySQL to create the `sudoku_boards` table with an automatic SHA-256 generated column:

```sql
CREATE TABLE sudoku_boards (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    solution_json JSON NOT NULL,
    solution_hash CHAR(64) GENERATED ALWAYS AS (SHA2(solution_json, 256)) STORED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 2. Configure Database Credentials
Create `sudoku_config.php` with your MariaDB/MySQL user details (grant `SELECT` and `INSERT` privileges on your database):

```php
<?php

if (basename(__FILE__) === basename(\$_SERVER['SCRIPT_FILENAME'] ?? '')) {
    http_response_code(403);
    exit('Forbidden');
}

return [
    'host'    => 'localhost',
    'name'    => 'sudoku_db',
    'user'    => 'sudoku_user',
    'pass'    => 'your_password_here',
    'charset' => 'utf8mb4',
];
```

> **Security Tip:** For production deployments, move `sudoku_config.php` one directory **above** your public web root (e.g., `/var/www/sudoku_config.php`) and update `db.php` to load `dirname(__DIR__) . '/sudoku_config.php'`.

### 3. Pre-Populate Boards 
Run the CLI seeder script from your terminal to insert 1,000 valid Sudoku boards in a single transaction:

```bash
php seed_boards.php

OR

 To create some puzzles view testpage.php which will save a puzzle every-time you click refresh.

 Note you could just use

$gameBoardJson = generateSudokuBoard();

 to generate a puzzle which is returned in json and skip the DB altogether 
```

---

## Usage

- **Play the Game:** Open `play.php` in your browser. Use the difficulty selector (`Easy`, `Medium`, `Hard`), click **New** to fetch a random board via `sudoku_api.php`, and click **Check Solution** to verify your grid.
- **Play With No DB:** Open `play_nodb.php` in your browser.
- **Embed in Another Page:** Include `sudoku_widget.php` inside any Bootstrap 5 layout container:
  ```php
  <div class="container py-4">
      <?php require __DIR__ . '/sudoku_widget.php'; ?>
  </div>
  ```
- **Test Single-Board Generation:** Open `testpage.php` in your browser to generate a single completed board, display it, and save it to MariaDB on each refresh.

---






## License

MIT License — feel free to use, modify, and share.
