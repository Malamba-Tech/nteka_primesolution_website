<?php /** @var int $code @var string $message */ ?>
<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Erro <?= (int) $code ?> · <?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="auth">
<main class="auth-wrapper">
    <div class="auth-card text-center">
        <p class="error-code"><?= (int) $code ?></p>
        <p class="mb-4"><?= e($message) ?></p>
        <a href="<?= url('/admin') ?>" class="btn btn-primary">Voltar ao painel</a>
    </div>
</main>
</body>
</html>
