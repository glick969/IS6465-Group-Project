<?php
/** Shared page shell for server-rendered pages: head, header with role-aware navigation, and footer. */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function page_start(string $title, string $current = '', string $note = 'Fictional data only'): void
{
    $css = h(app_url('assets/css/styles.css'));
    $icon = h(app_url('images/mark.svg'));
    $home = h(app_url('index.php'));
    echo '<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . h($title) . ' | Kitten Factory</title><link rel="icon" href="' . $icon . '" type="image/svg+xml">'
        . '<link rel="stylesheet" href="' . $css . '"></head>
<body><a class="skip" href="#main">Skip to content</a>
<header class="site-header"><a class="brand" href="' . $home . '"><img src="' . $icon . '" alt="" width="36" height="36">'
        . '<span>KITTEN FACTORY<small>CARBON SKIS / WORKSHOP</small></span></a>' . site_nav($current) . '</header>
<div class="demo-bar"><span class="dot"></span> COURSE PROJECT <span class="demo-detail">' . h($note) . '</span></div>
<main id="main" tabindex="-1">';
}

function page_end(string $module = 'Kitten Factory', array $scripts = []): void
{
    echo '</main>
<footer><span>Kitten Factory <span class="muted">/ ' . h($module) . '</span></span><span>IS 6465 · 2026</span></footer>';
    foreach ($scripts as $script) {
        echo '<script src="' . h(app_url('assets/js/' . $script)) . '" defer></script>';
    }
    echo "</body></html>\n";
}
