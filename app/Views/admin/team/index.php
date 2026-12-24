<?php
declare(strict_types=1);
/** @var array $members */
/** @var array $filters */
/** @var array|null $flash */
$e = static fn(?string $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<main class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h1 class="h3 mb-1">Gestão da Equipa</h1><p class="text-muted mb-0">Gerir os membros apresentados na página institucional.</p></div>
        <div class="d-flex gap-2">
            <a href="<?= url('/admin/institutional') ?>" class="btn btn-outline-secondary btn-sm">Institucional</a>
            <?php if (can('team.criar')): ?><a href="<?= url('/admin/team/create') ?>" class="btn btn-primary btn-sm">Novo Membro</a><?php endif; ?>
        </div></div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $e($flash['type'] ?? 'info') ?>"><?= $e($flash['message'] ?? '') ?></div>
    <?php endif; ?>

    <form method="GET" action="<?= url('/admin/team') ?>" class="row g-2 mb-3">
        <div class="col-md-5">
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Nome ou cargo" value="<?= $e($filters['search'] ?? '') ?>">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select form-select-sm">
                <option value="">Todos</option>
                <option value="ativo" <?= ($filters['status'] ?? '') === 'ativo' ? 'selected' : '' ?>>Ativo</option>
                <option value="inativo" <?= ($filters['status'] ?? '') === 'inativo' ? 'selected' : '' ?>>Inativo</option>
            </select>
        </div>
        <div class="col-md-4">
            <button class="btn btn-dark btn-sm" type="submit">Filtrar</button>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ordem</th>
                        <th>Nome</th>
                        <th>Cargo</th>
                        <th>Estado</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td><?= (int) $m['display_order'] ?></td>
                            <td><?= $e($m['name']) ?></td>
                            <td><?= $e($m['position']) ?></td>
                            <td>
                                <span class="badge bg-<?= $m['status'] === 'ativo' ? 'success' : 'secondary' ?>">
                                    <?= $e($m['status']) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="<?= url('/admin/team/' . (int) $m['id'] . '/edit') ?>" class="btn btn-outline-primary btn-sm">Editar</a>
                                <form method="POST" action="<?= url('/admin/team/' . (int) $m['id'] . '/status') ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="status" value="<?= $m['status'] === 'ativo' ? 'inativo' : 'ativo' ?>">
                                    <button class="btn btn-outline-warning btn-sm" type="submit">
                                        <?= $m['status'] === 'ativo' ? 'Desativar' : 'Ativar' ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>