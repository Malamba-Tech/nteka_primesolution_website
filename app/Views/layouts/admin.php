<?php
/** @var string $content */
$title       = $title ?? 'Painel';
$breadcrumbs = $breadcrumbs ?? [];   // ['Utilizadores' => '/admin/users', 'Novo' => null]
$scripts     = $scripts ?? '';       // JS extra de uma página específica
?>
<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title><?= e($title) ?> | N'teka Prime</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">

    <!-- Evita o "flash" de tema errado ao carregar (tem de ficar inline no <head>) -->
    <script>
      (() => {
        'use strict';
        const root = document.documentElement;
        if (root.getAttribute('data-lte-color-mode') === 'off') return;
        let stored = null;
        try { stored = localStorage.getItem('lte-theme'); } catch {}
        const authored = root.getAttribute('data-bs-theme');
        let resolved = 'light';
        if (stored === 'dark' || stored === 'light') resolved = stored;
        else if (authored === 'dark' || authored === 'light') resolved = authored;
        else if (globalThis.matchMedia('(prefers-color-scheme: dark)').matches) resolved = 'dark';
        root.setAttribute('data-bs-theme', resolved);
        root.style.colorScheme = resolved;
        if (resolved !== authored) root.setAttribute('data-lte-theme-resolved', '');
      })();
    </script>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource-variable/source-sans-3@5.3.1/index.css" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.17.1/styles/overlayscrollbars.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= asset('admin/css/adminlte.css') ?>">
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">

    <?php require __DIR__ . '/../partials/admin/navbar.php'; ?>
    <?php require __DIR__ . '/../partials/admin/sidebar.php'; ?>

    <main class="app-main">
        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <h1 class="mb-0 fs-3"><?= e($title) ?></h1>
                    </div>
                    <div class="col-sm-6">
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb float-sm-end">
                                <li class="breadcrumb-item"><a href="<?= url('/admin') ?>">Início</a></li>
                                <?php
                                $i = 0; $total = count($breadcrumbs);
                                foreach ($breadcrumbs as $label => $link):
                                    $i++;
                                    if ($link && $i < $total): ?>
                                        <li class="breadcrumb-item"><a href="<?= url($link) ?>"><?= e($label) ?></a></li>
                                    <?php else: ?>
                                        <li class="breadcrumb-item active" aria-current="page"><?= e($label) ?></li>
                                    <?php endif;
                                endforeach; ?>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
                <?php require __DIR__ . '/../partials/admin/flash.php'; ?>
                <?= $content ?>
            </div>
        </div>
    </main>

    <?php require __DIR__ . '/../partials/admin/footer.php'; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.17.1/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
<script src="<?= asset('admin/js/adminlte.js') ?>"></script>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const wrapper = document.querySelector('.sidebar-wrapper');
    const isMobile = window.innerWidth <= 992;
    if (wrapper && globalThis.OverlayScrollbarsGlobal?.OverlayScrollbars !== undefined && !isMobile) {
      OverlayScrollbarsGlobal.OverlayScrollbars(wrapper, {
        scrollbars: { theme: 'os-theme-light', autoHide: 'leave', clickScroll: true },
      });
    }
  });

  // data-confirm="..." nos formulários (convenção do projecto)
  document.addEventListener('submit', function (ev) {
    const msg = ev.target.getAttribute('data-confirm');
    if (msg && !confirm(msg)) ev.preventDefault();
  });
</script>

<?= $scripts ?>
</body>
</html>