<?php require_once __DIR__ . '/../helper/auth.php'; require_role(KF_STAFF); ?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="description" content="Kitten Factory ski product management midterm prototype"><title>Remove product | Kitten Factory</title><link rel="icon" href="../images/mark.svg" type="image/svg+xml"><link rel="stylesheet" href="../assets/css/styles.css"></head>
<body><a class="skip" href="#main">Skip to content</a>
<header class="site-header"><a class="brand" href="../index.php"><img src="../images/mark.svg" alt="" width="36" height="36"><span>KITTEN FACTORY<small>CARBON SKIS / WORKSHOP</small></span></a><?= site_nav('Products') ?></header>
<div class="demo-bar"><span class="dot"></span> COURSE PROJECT <span class="demo-detail">Fictional data · This page still uses temporary browser data until it is connected to the database</span></div>
<main id="main" tabindex="-1"><div class="breadcrumbs"><a href="index.php">Products</a> / Remove product</div><div class="page-heading"><div><span class="eyebrow">UC-P04 / EMPLOYEE DEMONSTRATION</span><h1>Remove product</h1><p>Check the product and its dependencies before making a change.</p></div></div><div id="page-error" class="notice error" role="alert" hidden></div><section class="panel" id="remove-content" hidden></section></main>
<footer><span>Kitten Factory <span class="muted">/ Product Management</span></span><span>IS 6465 · Member A contribution · 2026</span></footer>
<noscript><p class="notice">JavaScript is required for the interactive product demonstration. Enable JavaScript or review the wireframes in docs/wireframes.</p></noscript>
<script src="../assets/js/fixtures.js" defer></script>
<script src="../assets/js/products.js" defer></script></body></html>