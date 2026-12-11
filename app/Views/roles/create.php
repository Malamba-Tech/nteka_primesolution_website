<?php /** @var array $matrix @var array $current @var array $locked @var array $notGrantable */ ?>
<div class="mb-3"><a class="text-decoration-none" href="<?= url('/admin/roles') ?>"><i class="bi bi-arrow-left me-1"></i>Voltar aos perfis</a></div>

<form method="post" action="<?= url('/admin/roles') ?>" novalidate style="max-width: 960px">
    <?= csrf_field() ?>

    <section class="panel mb-3">
        <h2 class="h6 mb-3">Dados do perfil</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="name" class="form-label">Nome</label>
                <input type="text" id="name" name="name" maxlength="100" required
                       class="form-control <?= invalid('name') ?>" value="<?= e(old('name')) ?>">
                <div class="invalid-feedback"><?= e(error('name')) ?></div>
            </div>
            <div class="col-md-6">
                <label for="description" class="form-label">Descrição <span class="text-body-secondary fw-normal">(opcional)</span></label>
                <input type="text" id="description" name="description" maxlength="255"
                       class="form-control <?= invalid('description') ?>" value="<?= e(old('description')) ?>">
                <div class="invalid-feedback"><?= e(error('description')) ?></div>
            </div>
        </div>
    </section>

    <section class="panel mb-3">
        <h2 class="h6 mb-3">Permissões</h2>
        <?php if ($message = error('permissions')): ?>
            <div class="alert alert-danger" role="alert"><?= e($message) ?></div>
        <?php endif; ?>
        <?= \App\Core\View::partial('partials/permission_matrix', [
            'matrix'       => $matrix,
            'checked'      => (array) old('permission_ids', $current),
            'locked'       => $locked,
            'notGrantable' => $notGrantable,
        ]) ?>
    </section>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Criar perfil</button>
        <a class="btn btn-outline-secondary" href="<?= url('/admin/roles') ?>">Cancelar</a>
    </div>
</form>
