<?php
declare(strict_types=1);
/** @var array|null $company */
/** @var array $team */
$e = static fn(?string $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sobre Nós — <?= $e($company['name'] ?? "N'teka Prime Solution") ?></title>
</head>
<body class="bg-light">

    <main class="container py-5">
        <?php if (!$company): ?>
            <div class="alert alert-secondary">As informações institucionais não estão publicadas de momento.</div>
        <?php else: ?>
            <section class="mb-5">
                <h1 class="display-6 fw-bold"><?= $e($company['name']) ?></h1>
                <?php if (!empty($company['presentation'])): ?>
                    <p class="lead text-muted mt-3"><?= nl2br($e($company['presentation'])) ?></p>
                <?php endif; ?>
            </section>

            <?php if (!empty($company['history'])): ?>
                <section class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h4 fw-bold mb-3">História</h2>
                        <p class="mb-0"><?= nl2br($e($company['history'])) ?></p>
                    </div>
                </section>
            <?php endif; ?>

            <?php
            $hasMission = !empty($company['mission']);
            $hasVision  = !empty($company['vision']);
            $hasValues  = !empty($company['values_text']);
            if ($hasMission || $hasVision || $hasValues):
            ?>
                <section class="row g-4 mb-4">
                    <?php if ($hasMission): ?>
                        <div class="col-md-4">
                            <div class="card h-100 border-0 shadow-sm">
                                <div class="card-body">
                                    <h3 class="h5 fw-bold">Missão</h3>
                                    <p class="mb-0"><?= nl2br($e($company['mission'])) ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if ($hasVision): ?>
                        <div class="col-md-4">
                            <div class="card h-100 border-0 shadow-sm">
                                <div class="card-body">
                                    <h3 class="h5 fw-bold">Visão</h3>
                                    <p class="mb-0"><?= nl2br($e($company['vision'])) ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if ($hasValues): ?>
                        <div class="col-md-4">
                            <div class="card h-100 border-0 shadow-sm">
                                <div class="card-body">
                                    <h3 class="h5 fw-bold">Valores</h3>
                                    <p class="mb-0"><?= nl2br($e($company['values_text'])) ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if (!empty($company['differentiators'])): ?>
                <section class="card border-0 shadow-sm mb-5">
                    <div class="card-body">
                        <h2 class="h4 fw-bold mb-3">Diferenciais</h2>
                        <p class="mb-0"><?= nl2br($e($company['differentiators'])) ?></p>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($team !== []): ?>
                <section>
                    <h2 class="h4 fw-bold mb-4">Equipa</h2>
                    <div class="row row-cols-1 row-cols-md-3 g-4">
                        <?php foreach ($team as $member): ?>
                            <div class="col">
                                <div class="card h-100 border-0 shadow-sm">
                                    <?php if (!empty($member['photo'])): ?>
                                        <img src="<?= $e($member['photo']) ?>"
                                             alt="Fotografia de <?= $e($member['name']) ?>"
                                             class="card-img-top object-fit-cover" style="height: 220px;">
                                    <?php endif; ?>
                                    <div class="card-body">
                                        <h3 class="h5 fw-bold mb-1"><?= $e($member['name']) ?></h3>
                                        <div class="text-primary small fw-semibold mb-2"><?= $e($member['position']) ?></div>
                                        <?php if (!empty($member['biography'])): ?>
                                            <p class="text-muted small mb-0"><?= nl2br($e($member['biography'])) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>