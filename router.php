<?php
/**
 * Router for PHP's built-in web server:  php -S localhost:8000 router.php
 *
 * Blocks web access to the database file, SQL scripts, helper code, and other private files,
 * which Apache would block with the .htaccess files. Everything else is served normally.
 */
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

$blocked = '#(^|/)(helper|tools)(/|$)'               // shared PHP code, not pages
         . '|(^|/)DB/.*\.(sqlite|sqlite-journal|sql|php)$'  // database file, SQL scripts, init script
         . '|\.(sqlite|db|sql|log|env|py)$'            // private file types anywhere
         . '|(^|/)\.#i';                               // dotfiles such as .git and .htaccess

if (preg_match($blocked, $path)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "403 Forbidden\n";
    return true;
}
return false;   // let the built-in server handle the request normally
