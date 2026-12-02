<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';

$appConfig = require dirname(__DIR__, 2) . '/configs/appConfig.php';
$appName = $appConfig['app']['name'] ?? '';
$shortName = $appConfig['app']['short_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($shortName) ?> • Pediatric Healthcare & Appointments</title>

    <link href="<?= \PediaCare\Core\Router::url('/public/vendor/fonts/fonts.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">

    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/global.css?v=20261102-localfonts') ?>">
    <link rel="stylesheet" href="<?= \PediaCare\Core\Router::url('/public/styles/features/welcome/welcome.css?v=20261020-uiux18') ?>">
</head>
<body class="welcome-page">
    <?php require_once dirname(__DIR__) . '/components/navbar.php'; ?>

    <main id="main-content">
        <?php require_once dirname(__DIR__) . '/features/welcome/hero.php'; ?>
        <?php require_once dirname(__DIR__) . '/features/welcome/services.php'; ?>
        <?php require_once dirname(__DIR__) . '/features/welcome/about.php'; ?>
        <?php require_once dirname(__DIR__) . '/features/welcome/schedule.php'; ?>
        <?php require_once dirname(__DIR__) . '/features/welcome/contact.php'; ?>
    </main>

    <?php require_once dirname(__DIR__) . '/components/footer.php'; ?>

    <script type="module" src="<?= \PediaCare\Core\Router::url('/public/scripts/features/welcome/welcome.js?v=20261011-pedia-care-old-match') ?>"></script>
</body>
</html>
