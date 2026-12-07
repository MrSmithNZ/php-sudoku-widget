<?php


if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    http_response_code(403);
    exit('Forbidden');
}

return [
    'host'    => 'localhost',
    'name'    => 'DBNAME',
    'user'    => 'DBUSER',
    'pass'    => 'DBPASS',
    'charset' => 'utf8mb4',
];
