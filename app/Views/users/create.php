<?php /** @var array $roles @var array $selected */ ?>
<div class="mb-3"><a class="text-decoration-none" href="<?= url('/admin/users') ?>"><i class="bi bi-arrow-left me-1"></i>Voltar aos utilizadores</a></div>

<div class="panel" style="max-width: 860px">
    <?= \App\Core\View::partial('users/_form', ['mode' => 'create', 'user' => [], 'roles' => $roles, 'selected' => $selected]) ?>
</div>
