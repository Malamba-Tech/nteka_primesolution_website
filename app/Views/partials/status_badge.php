<?php /** @var string $status 'active' | 'inactive' */ ?>
<?php if ($status === 'active'): ?>
    <span class="badge text-bg-success">Activo</span>
<?php else: ?>
    <span class="badge text-bg-secondary">Inactivo</span>
<?php endif; ?>
