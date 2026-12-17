<?php require __DIR__ . '/../inc/front.php';
serve_path(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
