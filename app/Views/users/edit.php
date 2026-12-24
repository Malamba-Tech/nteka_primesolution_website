<?php
/** @var array $user @var array $roles @var array $assigned @var array $selected */
$inactiveAssigned = array_filter($assigned, static fn ($r) => $r['status'] !== 'active');
?>
<div class="mb-3"><a class="text-decoration-none" href="<?= url('/admin/users/' . (int) $user['id']) ?>"><i class="bi bi-arrow-left me-1"></i>Voltar a <?= e($user['name']) ?></a></div>

<?php if ($inactiveAssigned): ?>
    <div class="alert alert-warning" role="alert" style="max-width: 860px">
        Perfis inactivos atribuídos a esta conta (<?= e(implode(', ', array_column($inactiveAssigned, 'name'))) ?>) serão retirados ao guardar,
        porque só é possível atribuir perfis activos.
    </div>
<?php endif; ?>

<div class="panel" style="max-width: 860px">
    <?= \App\Core\View::partial('users/_form', ['mode' => 'edit', 'user' => $user, 'roles' => $roles, 'selected' => $selected]) ?>
</div>
