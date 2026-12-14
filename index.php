<?php
// Vibebox - Root entry for shared hosting (InfinityFree)
// NOT needed on XAMPP localhost

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (preg_match('#^/(app|core|config|vendor|storage|\.)#', $path)) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/public/index.php';
