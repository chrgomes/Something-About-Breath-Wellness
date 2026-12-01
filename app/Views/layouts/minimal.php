<?php /** @var string $content */ ?>
<!doctype html>
<html lang="en-CA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle ?? 'Admin') ?></title>
    <?= App\Core\View::partial('partials/head-icons') ?>
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/site.css') ?>">
</head>
<body class="minimal-body">
<main id="main" class="minimal-main">
    <?= $content ?>
</main>
</body>
</html>
