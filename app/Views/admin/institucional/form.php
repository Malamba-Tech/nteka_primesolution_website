<?php
declare(strict_types=1);
/** @var array|null $company */
/** @var array $errors */
/** @var array $old */
$val = static fn(string $k, string $default = ''): string =>
    htmlspecialchars((string) ($old[$k] ?? $company[$k] ?? $default), ENT_QUOTES, 'UTF-8');
?>
<main class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3"><div><h1 class="h3 mb-1">Editar informações institucionais</h1><p class="text-muted mb-0">Conteúdo apresentado na página pública Sobre Nós.</p></div><a class="btn btn-outline-secondary" href="<?= url('/admin/institutional') ?>">Voltar</a></div>
    <?php if ($errors !== []): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $msg): ?>
                    <li><?= htmlspecialchars((string) $msg, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= url('/admin/institutional') ?>" class="card border-0 shadow-sm">
        <?= csrf_field() ?>
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label">Nome da Empresa</label>
                <input type="text" name="name" class="form-control" required value="<?= $val('name') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= $val('email') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Telefone</label>
                <input type="text" name="phone" class="form-control" value="<?= $val('phone') ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Apresentação</label>
                <textarea name="presentation" rows="3" class="form-control"><?= $val('presentation') ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label">História</label>
                <textarea name="history" rows="4" class="form-control"><?= $val('history') ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label">Missão</label>
                <textarea name="mission" rows="3" class="form-control"><?= $val('mission') ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label">Visão</label>
                <textarea name="vision" rows="3" class="form-control"><?= $val('vision') ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label">Valores</label>
                <textarea name="values_text" rows="3" class="form-control"><?= $val('values_text') ?></textarea>
            </div>
            <div class="col-md-8">
                <label class="form-label">Diferenciais</label>
                <textarea name="differentiators" rows="3" class="form-control"><?= $val('differentiators') ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="form-label">Estado</label>
                <?php $st = $old['status'] ?? $company['status'] ?? 'rascunho'; ?>
                <select name="status" class="form-select">
                    <option value="rascunho" <?= $st === 'rascunho' ? 'selected' : '' ?>>Rascunho</option>
                    <option value="ativo" <?= $st === 'ativo' ? 'selected' : '' ?>>Ativo</option>
                    <option value="inativo" <?= $st === 'inativo' ? 'selected' : '' ?>>Inativo</option>
                </select>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="publish" value="1" id="publishCheck"
                            <?= !empty($company['published_at']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="publishCheck">Publicar na área pública</label>
                </div>
            </div>
        </div>
        <div class="card-footer bg-white text-end">
            <button type="submit" class="btn btn-primary">Guardar</button>
        </div>
    </form>
</main>