<?php
/**
 * Formulário partilhado por create.php e edit.php.
 * @var string $mode      'create' | 'edit'
 * @var array  $user      dados actuais (vazio na criação)
 * @var array  $roles     perfis activos disponíveis
 * @var array  $selected  IDs dos perfis seleccionados
 */
$isEdit = $mode === 'edit';
$action = $isEdit ? url('/admin/users/' . (int) $user['id'] . '/update') : url('/admin/users');
$cancel = $isEdit ? url('/admin/users/' . (int) $user['id']) : url('/admin/users');
$selectedIds = array_map('intval', (array) old('role_ids', $selected));
?>
<form method="post" action="<?= $action ?>" novalidate>
    <?= csrf_field() ?>

    <?php if ($message = error('form')): ?>
        <div class="alert alert-danger" role="alert"><?= e($message) ?></div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-md-6">
            <label for="name" class="form-label">Nome completo</label>
            <input type="text" id="name" name="name" maxlength="150" required
                   class="form-control <?= invalid('name') ?>" value="<?= e(old('name', $user['name'] ?? '')) ?>">
            <div class="invalid-feedback"><?= e(error('name')) ?></div>
        </div>

        <div class="col-md-6">
            <label for="email" class="form-label">E-mail</label>
            <input type="email" id="email" name="email" maxlength="190" required autocomplete="off"
                   class="form-control <?= invalid('email') ?>" value="<?= e(old('email', $user['email'] ?? '')) ?>">
            <div class="invalid-feedback"><?= e(error('email')) ?></div>
        </div>

        <div class="col-md-6">
            <label for="phone" class="form-label">Telefone <span class="text-body-secondary fw-normal">(opcional)</span></label>
            <input type="tel" id="phone" name="phone" maxlength="30" placeholder="+244 9XX XXX XXX"
                   class="form-control <?= invalid('phone') ?>" value="<?= e(old('phone', $user['phone'] ?? '')) ?>">
            <div class="invalid-feedback"><?= e(error('phone')) ?></div>
        </div>

        <?php if ($isEdit): ?>
            <div class="col-md-6">
                <label class="form-label">ID da conta</label>
                <input type="text" class="form-control" value="#<?= (int) $user['id'] ?>" disabled>
                <div class="form-text">O ID não pode ser alterado. O estado da conta altera-se pelos botões Activar e Desactivar.</div>
            </div>
        <?php else: ?>
            <div class="col-md-6">
                <label for="status" class="form-label">Estado</label>
                <select id="status" name="status" class="form-select <?= invalid('status') ?>">
                    <option value="active" <?= old('status', 'active') === 'active' ? 'selected' : '' ?>>Activo</option>
                    <option value="inactive" <?= old('status', 'active') === 'inactive' ? 'selected' : '' ?>>Inactivo</option>
                </select>
                <div class="invalid-feedback"><?= e(error('status')) ?></div>
            </div>

            <div class="col-md-6">
                <label for="password" class="form-label">Palavra-passe inicial</label>
                <input type="password" id="password" name="password" autocomplete="new-password" required
                       class="form-control <?= invalid('password') ?>">
                <div class="invalid-feedback"><?= e(error('password')) ?></div>
                <div class="form-text">Mínimo de 8 caracteres, com letras e números.</div>
            </div>

            <div class="col-md-6">
                <label for="password_confirmation" class="form-label">Confirmar palavra-passe</label>
                <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required
                       class="form-control <?= invalid('password_confirmation') ?>">
                <div class="invalid-feedback"><?= e(error('password_confirmation')) ?></div>
            </div>
        <?php endif; ?>

        <div class="col-12">
            <fieldset>
                <legend class="form-label fs-6">Perfis</legend>
                <?php if (!$roles): ?>
                    <p class="text-danger small mb-0">Não existem perfis activos. Crie ou active um perfil antes de continuar.</p>
                <?php endif; ?>
                <?php foreach ($roles as $role): $rid = (int) $role['id']; ?>
                    <div class="form-check mb-1">
                        <input class="form-check-input <?= invalid('role_ids') ?>" type="checkbox" name="role_ids[]"
                               id="role_<?= $rid ?>" value="<?= $rid ?>" <?= in_array($rid, $selectedIds, true) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="role_<?= $rid ?>">
                            <?= e($role['name']) ?>
                            <?php if ($role['description']): ?><span class="d-block small text-body-secondary"><?= e($role['description']) ?></span><?php endif; ?>
                        </label>
                    </div>
                <?php endforeach; ?>
                <?php if ($message = error('role_ids')): ?>
                    <div class="text-danger small mt-1" role="alert"><?= e($message) ?></div>
                <?php endif; ?>
            </fieldset>
        </div>
    </div>

    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Guardar alterações' : 'Criar utilizador' ?></button>
        <a class="btn btn-outline-secondary" href="<?= $cancel ?>">Cancelar</a>
    </div>
</form>
