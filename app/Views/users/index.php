<?php
/**
 * @var array $users          resultado paginado (data, total, page, ...)
 * @var array $filters        q, status, role_id
 * @var array $roles          todos os perfis (para o filtro)
 * @var int|null $currentUserId
 */
$hasFilters = $filters['q'] !== '' || $filters['status'] !== '' || $filters['role_id'] > 0;
$returnTo = current_path() . ($_GET ? '?' . http_build_query($_GET) : '');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-body-secondary mb-0">Contas dos colaboradores com acesso ao painel.</p>
    <?php if (can('users.criar')): ?>
        <a class="btn btn-primary" href="<?= url('/admin/users/create') ?>"><i class="bi bi-plus-lg me-1"></i>Novo utilizador</a>
    <?php endif; ?>
</div>

<form method="get" action="<?= url('/admin/users') ?>" class="panel mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-5">
            <label for="q" class="form-label small mb-1">Pesquisar</label>
            <input type="search" id="q" name="q" class="form-control" value="<?= e($filters['q']) ?>" placeholder="Nome, e-mail ou telefone">
        </div>
        <div class="col-6 col-md-2">
            <label for="status" class="form-label small mb-1">Estado</label>
            <select id="status" name="status" class="form-select">
                <option value="">Todos</option>
                <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Activo</option>
                <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Inactivo</option>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label for="role_id" class="form-label small mb-1">Perfil</label>
            <select id="role_id" name="role_id" class="form-select">
                <option value="">Todos</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?= (int) $role['id'] ?>" <?= $filters['role_id'] === (int) $role['id'] ? 'selected' : '' ?>><?= e($role['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill">Filtrar</button>
            <?php if ($hasFilters): ?>
                <a class="btn btn-outline-secondary" href="<?= url('/admin/users') ?>" title="Limpar filtros" aria-label="Limpar filtros"><i class="bi bi-x-lg"></i></a>
            <?php endif; ?>
        </div>
    </div>
</form>

<div class="panel p-0">
    <?php if (!$users['data']): ?>
        <div class="p-4 text-center text-body-secondary">
            <?php if ($hasFilters): ?>
                Nenhum utilizador corresponde à pesquisa. <a href="<?= url('/admin/users') ?>">Limpar filtros</a>
            <?php else: ?>
                Ainda não existem utilizadores.
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">E-mail</th>
                        <th scope="col">Perfil</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Criado em</th>
                        <th scope="col" class="text-end">Acções</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($users['data'] as $u):
                    $id = (int) $u['id'];
                    $isPrimary = (int) $u['is_primary_admin'] === 1;
                    $isSelf = $currentUserId === $id;
                ?>
                    <tr>
                        <td>
                            <a class="fw-semibold text-decoration-none" href="<?= url("/admin/users/{$id}") ?>"><?= e($u['name']) ?></a>
                            <?php if ($isPrimary): ?><span class="badge text-bg-light border ms-1">Principal</span><?php endif; ?>
                            <?php if ($isSelf): ?><span class="badge text-bg-light border ms-1">Você</span><?php endif; ?>
                        </td>
                        <td><?= e($u['email']) ?></td>
                        <td><?= e($u['roles'] ?: '—') ?></td>
                        <td><?= \App\Core\View::partial('partials/status_badge', ['status' => $u['status']]) ?></td>
                        <td class="text-nowrap"><?= e(format_datetime($u['created_at'])) ?></td>
                        <td>
                            <div class="d-flex justify-content-end gap-1">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= url("/admin/users/{$id}") ?>">Ver</a>
                                <?php if (can('users.editar')): ?>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= url("/admin/users/{$id}/edit") ?>">Editar</a>
                                <?php endif; ?>

                                <?php if ($u['status'] === 'active' && can('users.desactivar') && !$isPrimary && !$isSelf): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal" data-bs-target="#confirmModal"
                                            data-action="<?= url("/admin/users/{$id}/deactivate") ?>"
                                            data-return="<?= e($returnTo) ?>"
                                            data-variant="danger"
                                            data-title="Desactivar utilizador"
                                            data-confirm-label="Desactivar"
                                            data-message="<?= e("{$u['name']} deixa de poder iniciar sessão. Os dados e o histórico são mantidos.") ?>">
                                        Desactivar
                                    </button>
                                <?php elseif ($u['status'] === 'inactive' && can('users.activar')): ?>
                                    <button type="button" class="btn btn-sm btn-outline-success"
                                            data-bs-toggle="modal" data-bs-target="#confirmModal"
                                            data-action="<?= url("/admin/users/{$id}/activate") ?>"
                                            data-return="<?= e($returnTo) ?>"
                                            data-variant="success"
                                            data-title="Activar utilizador"
                                            data-confirm-label="Activar"
                                            data-message="<?= e("{$u['name']} volta a poder iniciar sessão no painel.") ?>">
                                        Activar
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-3 border-top">
            <?= \App\Core\View::partial('partials/pagination', ['pagination' => $users]) ?>
        </div>
    <?php endif; ?>
</div>

<?= \App\Core\View::partial('partials/confirm_modal') ?>
