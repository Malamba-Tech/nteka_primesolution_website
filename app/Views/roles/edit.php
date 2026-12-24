<?php
/** @var array $role @var array $matrix @var array $current @var array $locked @var array $notGrantable */
$id = (int) $role['id'];
$isSystem = (int) $role['is_system'] === 1;
$returnTo = "/admin/roles/{$id}/edit";
?>
<div class="mb-3"><a class="text-decoration-none" href="<?= url('/admin/roles') ?>"><i class="bi bi-arrow-left me-1"></i>Voltar aos perfis</a></div>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3" style="max-width: 960px">
    <h2 class="h4 mb-0"><?= e($role['name']) ?> <?= \App\Core\View::partial('partials/status_badge', ['status' => $role['status']]) ?></h2>
    <div class="d-flex gap-2">
        <?php if (can('users.consultar')): ?>
            <a class="btn btn-outline-secondary" href="<?= url('/admin/users?role_id=' . $id) ?>"><i class="bi bi-people me-1"></i>Ver utilizadores</a>
        <?php endif; ?>

        <?php if ($role['status'] === 'active' && can('roles.desactivar') && !$isSystem): ?>
            <button type="button" class="btn btn-outline-danger"
                    data-bs-toggle="modal" data-bs-target="#confirmModal"
                    data-action="<?= url("/admin/roles/{$id}/deactivate") ?>"
                    data-return="<?= e($returnTo) ?>"
                    data-variant="danger"
                    data-title="Desactivar perfil"
                    data-confirm-label="Desactivar"
                    data-message="<?= e("O perfil {$role['name']} deixa de poder ser atribuído. Só é possível desactivar se nenhuma conta activa ficar sem perfil válido.") ?>">
                Desactivar
            </button>
        <?php elseif ($role['status'] === 'inactive' && can('roles.activar')): ?>
            <button type="button" class="btn btn-outline-success"
                    data-bs-toggle="modal" data-bs-target="#confirmModal"
                    data-action="<?= url("/admin/roles/{$id}/activate") ?>"
                    data-return="<?= e($returnTo) ?>"
                    data-variant="success"
                    data-title="Activar perfil"
                    data-confirm-label="Activar"
                    data-message="<?= e("O perfil {$role['name']} volta a poder ser atribuído a utilizadores.") ?>">
                Activar
            </button>
        <?php endif; ?>
    </div>
</div>

<?php if ($isSystem): ?>
    <div class="alert alert-info" role="alert" style="max-width: 960px">
        Perfil de sistema: não pode ser desactivado, o nome não muda e mantém sempre todas as permissões de
        utilizadores, perfis e permissões, para que nunca fique ninguém impedido de gerir o painel.
    </div>
<?php endif; ?>

<div style="max-width: 960px">
    <section class="panel mb-3">
        <h3 class="h6 mb-3">Dados do perfil</h3>
        <form method="post" action="<?= url("/admin/roles/{$id}/update") ?>" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label">Nome</label>
                    <input type="text" id="name" name="name" maxlength="100" required <?= $isSystem ? 'disabled' : '' ?>
                           class="form-control <?= invalid('name') ?>" value="<?= e(old('name', $role['name'])) ?>">
                    <div class="invalid-feedback"><?= e(error('name')) ?></div>
                </div>
                <div class="col-md-6">
                    <label for="description" class="form-label">Descrição <span class="text-body-secondary fw-normal">(opcional)</span></label>
                    <input type="text" id="description" name="description" maxlength="255"
                           class="form-control <?= invalid('description') ?>" value="<?= e(old('description', $role['description'] ?? '')) ?>">
                    <div class="invalid-feedback"><?= e(error('description')) ?></div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3">Guardar dados</button>
        </form>
    </section>

    <section class="panel">
        <h3 class="h6 mb-3">Permissões</h3>
        <form method="post" action="<?= url("/admin/roles/{$id}/permissions") ?>" novalidate>
            <?= csrf_field() ?>
            <?php if ($message = error('permissions')): ?>
                <div class="alert alert-danger" role="alert"><?= e($message) ?></div>
            <?php endif; ?>
            <?= \App\Core\View::partial('partials/permission_matrix', [
                'matrix'       => $matrix,
                'checked'      => (array) old('permission_ids', $current),
                'locked'       => $locked,
                'notGrantable' => $notGrantable,
            ]) ?>
            <button type="submit" class="btn btn-primary mt-3">Guardar permissões</button>
        </form>
    </section>
</div>

<?= \App\Core\View::partial('partials/confirm_modal') ?>
