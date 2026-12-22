<?php
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$uri = rawurldecode($uri);
if (preg_match('#(^|/)\.env(?:\.|$)#i', $uri) || str_starts_with($uri, '/storage/') || str_starts_with($uri, '/.git/')) {
    http_response_code(404); exit('Not found');
}
if (str_starts_with($uri, '/api/')) {
    $apiPath = trim(substr($uri, 5), '/');
    $_GET['path'] = $apiPath;
    require __DIR__ . '/public/api/index.php';
    return true;
}
if ($uri === '/') {
    require __DIR__ . '/index.php';
    return true;
}
if ($uri === '/program-prioritas.php') {
    require __DIR__ . '/public/program-prioritas.php';
    return true;
}
$file = __DIR__ . $uri;
if ($uri !== '/' && is_file($file)) return false;
http_response_code(404);
if (is_file(__DIR__ . '/public/404.html')) { require __DIR__ . '/public/404.html'; } else { echo 'Halaman tidak ditemukan.'; }
return true;
