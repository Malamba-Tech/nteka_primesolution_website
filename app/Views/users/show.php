<?php
/**
 * @var array $user  @var array $userRoles  @var array $history  @var int|null $currentUserId
 */
$id = (int) $user['id'];
$isPrimary = (int) $user['is_primary_admin'] === 1;
$isSelf = $currentUserId === $id;
$returnTo = '/admin/users/' . $id;
$actionLabels = [
    'user.created'       => 'Conta criada',
    'user.updated'       => 'Dados actualizados',
    'user.roles_changed' => 'Perfis alterados',
    'user.activated'     => 'Conta activada',
    'user.deactivated'   => 'Conta desactivada',
];
?>
<div class="mb-3"><a class="text-decoration-none" href="<?= url('/admin/users') ?>"><i class="bi bi-arrow-left me-1"></i>Voltar aos utilizadores</a></div>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <h2 class="h4 mb-1"><?= e($user['name']) ?> <?= \App\Core\View::partial('partials/status_badge', ['status' => $user['status']]) ?></h2>
        <p class="text-body-secondary mb-0">
            <?= e($user['email']) ?>
            <?php if ($isPrimary): ?> · Primeiro administrador<?php endif; ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <?php if (can('users.editar')): ?>
            <a class="btn btn-outline-secondary" href="<?= url("/admin/users/{$id}/edit") ?>"><i class="bi bi-pencil me-1"></i>Editar</a>
        <?php endif; ?>

        <?php if ($user['status'] === 'active' && can('users.desactivar') && !$isPrimary && !$isSelf): ?>
            <button type="button" class="btn btn-outline-danger"
                    data-bs-toggle="modal" data-bs-target="#confirmModal"
                    data-action="<?= url("/admin/users/{$id}/deactivate") ?>"
                    data-return="<?= e($returnTo) ?>"
                    data-variant="danger"
                    data-title="Desactivar utilizador"
                    data-confirm-label="Desactivar"
                    data-message="<?= e("{$user['name']} deixa de poder iniciar sessão. Os dados e o histórico são mantidos.") ?>">
                Desactivar
            </button>
        <?php elseif ($user['status'] === 'inactive' && can('users.activar')): ?>
            <button type="button" class="btn btn-outline-success"
                    data-bs-toggle="modal" data-bs-target="#confirmModal"
                    data-action="<?= url("/admin/users/{$id}/activate") ?>"
                    data-return="<?= e($returnTo) ?>"
                    data-variant="success"
                    data-title="Activar utilizador"
                    data-confirm-label="Activar"
                    data-message="<?= e("{$user['name']} volta a poder iniciar sessão no painel.") ?>">
                Activar
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <section class="panel h-100">
            <h3 class="h6 mb-3">Dados da conta</h3>
            <dl class="row mb-0">
                <dt class="col-sm-4 fw-normal text-body-secondary">E-mail</dt>
                <dd class="col-sm-8"><?= e($user['email']) ?></dd>
                <dt class="col-sm-4 fw-normal text-body-secondary">Telefone</dt>
                <dd class="col-sm-8"><?= e($user['phone'] ?: '—') ?></dd>
                <dt class="col-sm-4 fw-normal text-body-secondary">Estado</dt>
                <dd class="col-sm-8"><?= $user['status'] === 'active' ? 'Activo' : 'Inactivo' ?></dd>
                <dt class="col-sm-4 fw-normal text-body-secondary">Último acesso</dt>
                <dd class="col-sm-8"><?= e(format_datetime($user['last_login_at'])) ?></dd>
                <dt class="col-sm-4 fw-normal text-body-secondary">Criado em</dt>
                <dd class="col-sm-8"><?= e(format_datetime($user['created_at'])) ?></dd>
                <dt class="col-sm-4 fw-normal text-body-secondary">Actualizado em</dt>
                <dd class="col-sm-8 mb-0"><?= e(format_datetime($user['updated_at'])) ?></dd>
            </dl>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="panel h-100">
            <h3 class="h6 mb-3">Perfis</h3>
            <?php if (!$userRoles): ?>
                <p class="text-body-secondary mb-0">Sem perfis atribuídos.</p>
            <?php else: ?>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($userRoles as $role): ?>
                        <li class="mb-2">
                            <span class="fw-semibold"><?= e($role['name']) ?></span>
                            <?php if ($role['status'] !== 'active'): ?><span class="badge text-bg-secondary ms-1">Inactivo</span><?php endif; ?>
                            <?php if ($role['description']): ?><span class="d-block small text-body-secondary"><?= e($role['description']) ?></span><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <?php if (can('activity.consultar')): ?>
        <div class="col-12">
            <section class="panel">
                <h3 class="h6 mb-3">Histórico desta conta</h3>
                <?php if (!$history): ?>
                    <p class="text-body-secondary mb-0">Ainda não há operações registadas.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th scope="col">Operação</th><th scope="col">Responsável</th><th scope="col">Data e hora</th></tr></thead>
                            <tbody>
                            <?php foreach ($history as $entry): ?>
                                <tr>
                                    <td><?= e($actionLabels[$entry['action']] ?? $entry['action']) ?></td>
                                    <td><?= e($entry['actor_name'] ?? 'Sistema') ?></td>
                                    <td class="text-nowrap"><?= e(format_datetime($entry['created_at'], 'd/m/Y H:i:s')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    <?php endif; ?>
</div>

<?= \App\Core\View::partial('partials/confirm_modal') ?>
