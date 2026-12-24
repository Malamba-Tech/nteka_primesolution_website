<?php
declare(strict_types=1);
/** @var array|null $company */
/** @var array $team */
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($company['name'] ?? 'Institucional', ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <!-- Cabeçalho Institucional -->
    <header class="bg-white border-bottom py-5">
        <div class="container">
            <?php if ($company): ?>
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <span class="badge bg-success-subtle text-success mb-2">Perfil Público</span>
                        <h1 class="display-5 fw-bold mb-3">
                            <?= htmlspecialchars($company['name'], ENT_QUOTES, 'UTF-8') ?>
                        </h1>
                        <p class="lead text-muted mb-0">
                            Conheça a nossa organização e a equipa responsável pelos nossos projetos e serviços.
                        </p>
                    </div>
                    <div class="col-lg-4">
                        <div class="card border-0 bg-light">
                            <div class="card-body">
                                <h6 class="text-uppercase text-muted small fw-bold mb-3">Contactos</h6>
                                <p class="mb-2">
                                    <i class="bi bi-envelope text-primary me-2"></i>
                                    <?= htmlspecialchars($company['email'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <?php if (!empty($company['phone'])): ?>
                                    <p class="mb-0">
                                        <i class="bi bi-telephone text-primary me-2"></i>
                                        <?= htmlspecialchars($company['phone'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-info mb-0">
                    <i class="bi bi-info-circle me-2"></i>
                    As informações institucionais ainda não foram publicadas.
                </div>
            <?php endif; ?>
        </div>
    </header>

    <!-- Equipa -->
    <main class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="h3 fw-bold mb-0">A Nossa Equipa</h2>
            <span class="badge bg-secondary rounded-pill"><?= count($team) ?> membros</span>
        </div>

        <?php if (empty($team)): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-people fs-1 d-block mb-2"></i>
                    Nenhum membro publicado no momento.
                </div>
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                <?php foreach ($team as $member): ?>
                    <div class="col">
                        <div class="card h-100 border-0 shadow-sm">
                            <?php if (!empty($member['photo'])): ?>
                                <img
                                    src="<?= htmlspecialchars($member['photo'], ENT_QUOTES, 'UTF-8') ?>"
                                    class="card-img-top object-fit-cover"
                                    style="height: 220px;"
                                    alt="<?= htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8') ?>"
                                >
                            <?php else: ?>
                                <div class="bg-secondary-subtle d-flex align-items-center justify-content-center" style="height: 220px;">
                                    <i class="bi bi-person-circle text-secondary" style="font-size: 4rem;"></i>
                                </div>
                            <?php endif; ?>

                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title fw-bold mb-1">
                                    <?= htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8') ?>
                                </h5>
                                <p class="text-primary small fw-semibold mb-3">
                                    <?= htmlspecialchars($member['position'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <p class="card-text text-muted small flex-grow-1">
                                    <?= nl2br(htmlspecialchars((string) ($member['biography'] ?? ''), ENT_QUOTES, 'UTF-8')) ?>
                                </p>
                                <?php if (!empty($member['phone'])): ?>
                                    <div class="pt-3 border-top small text-muted">
                                        <i class="bi bi-telephone me-1"></i>
                                        <?= htmlspecialchars($member['phone'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>