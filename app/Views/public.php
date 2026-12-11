<?php
declare(strict_types=1);

/** @var string $content */

$title       = $title ?? 'Início';
$description = $description ?? "N'teka Prime Solution: serviços, produtos e soluções para o seu negócio.";
$bodyClass   = $bodyClass ?? 'index-page';
?>

<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($title) ?> | N'teka Prime Solution</title>

    <meta name="description" content="<?= e($description) ?>">

    <link href="<?= asset('site/img/favicon.png') ?>" rel="icon">
    <link href="<?= asset('site/img/apple-touch-icon.png') ?>" rel="apple-touch-icon">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&family=Raleway:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Nunito:ital,wght@0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

    <!-- Vendor CSS -->
    <link href="<?= asset('site/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= asset('site/vendor/bootstrap-icons/bootstrap-icons.css') ?>" rel="stylesheet">
    <link href="<?= asset('site/vendor/aos/aos.css') ?>" rel="stylesheet">
    <link href="<?= asset('site/vendor/glightbox/css/glightbox.min.css') ?>" rel="stylesheet">
    <link href="<?= asset('site/vendor/swiper/swiper-bundle.min.css') ?>" rel="stylesheet">

    <!-- Main CSS -->
    <link href="<?= asset('site/css/main.css') ?>" rel="stylesheet">
</head>

<body class="<?= e($bodyClass) ?>">

    <!-- Header -->
    <?php require __DIR__ . '/partials/public/header.php'; ?>

    <!-- Page Content -->
    <main class="main">
        <?= $content ?? '' ?>
    </main>

    <!-- Footer -->
    <?php require __DIR__ . '/partials/public/footer.php'; ?>

    <!-- Scroll Top -->
    <a href="#"
       id="scroll-top"
       class="scroll-top d-flex align-items-center justify-content-center">
        <i class="bi bi-arrow-up-short"></i>
    </a>

    <!-- Preloader -->
    <div id="preloader"></div>

    <!-- Vendor JS -->
    <script src="<?= asset('site/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= asset('site/vendor/aos/aos.js') ?>"></script>
    <script src="<?= asset('site/vendor/glightbox/js/glightbox.min.js') ?>"></script>
    <script src="<?= asset('site/vendor/imagesloaded/imagesloaded.pkgd.min.js') ?>"></script>
    <script src="<?= asset('site/vendor/isotope-layout/isotope.pkgd.min.js') ?>"></script>
    <script src="<?= asset('site/vendor/waypoints/noframework.waypoints.js') ?>"></script>
    <script src="<?= asset('site/vendor/swiper/swiper-bundle.min.js') ?>"></script>

    <!-- Main JS -->
    <script src="<?= asset('site/js/main.js') ?>"></script>

</body>
</html>
