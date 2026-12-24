<?php
declare(strict_types=1);
/** @var array|null $member */
/** @var array $errors */
/** @var array $old */
$isEdit = is_array($member);
$action = $isEdit ? url('/admin/team/' . (int) $member['id'] . '/update') : url('/admin/team');
$val = static fn(string $k, string $default = ''): string =>
    htmlspecialchars((string) ($old[$k] ?? $member[$k] ?? $default), ENT_QUOTES, 'UTF-8');
?>
<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0 fw-bold"><?= $isEdit ? 'Editar Membro' : 'Registar Membro' ?></h1>
        <a href="<?= url('/admin/team') ?>" class="btn btn-outline-secondary btn-sm">Voltar</a>
    </div>

    <?php if ($errors !== []): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $msg): ?>
                    <li><?= htmlspecialchars((string) $msg, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= $action ?>" class="card border-0 shadow-sm">
        <?= csrf_field() ?>
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label">Nome</label>
                <input type="text" name="name" class="form-control" required value="<?= $val('name') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Função / Cargo</label>
                <input type="text" name="position" class="form-control" required value="<?= $val('position') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Ordem de Exibição</label>
                <input type="number" name="display_order" class="form-control" min="0" value="<?= $val('display_order', '0') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Estado</label>
                <?php $st = $old['status'] ?? $member['status'] ?? 'inativo'; ?>
                <select name="status" class="form-select">
                    <option value="inativo" <?= $st === 'inativo' ? 'selected' : '' ?>>Inativo</option>
                    <option value="ativo" <?= $st === 'ativo' ? 'selected' : '' ?>>Ativo</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">ID de Media (M10, opcional)</label>
                <input type="number" name="media_id" class="form-control" value="<?= $val('media_id') ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Fotografia (URL/caminho opcional)</label>
                <input type="text" name="photo" class="form-control" value="<?= $val('photo') ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Breve Biografia</label>
                <textarea name="biography" rows="4" class="form-control"><?= $val('biography') ?></textarea>
            </div>
        </div>
        <div class="card-footer bg-white text-end">
            <button type="submit" class="btn btn-primary">Guardar</button>
        </div>
    </form>
</main>