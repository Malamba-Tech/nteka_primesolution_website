<?php /** @var array $stats */ ?>
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box text-bg-primary">
            <div class="inner"><h3><?= (int)$stats['users_total'] ?></h3><p>Utilizadores</p></div>
            <i class="bi bi-people small-box-icon" style="font-size:4rem"></i>
            <?php if (can('users.consultar')): ?>
            <a href="<?= url('/admin/users') ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                Ver todos <i class="bi bi-link-45deg"></i>
            </a>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box text-bg-success">
            <div class="inner"><h3><?= (int)$stats['users_active'] ?></h3><p>Contas activas</p></div>
            <i class="bi bi-person-check small-box-icon" style="font-size:4rem"></i>
            <a href="<?= url('/admin/users?status=active') ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                Ver <i class="bi bi-link-45deg"></i>
            </a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box text-bg-warning">
            <div class="inner"><h3><?= (int)$stats['users_inactive'] ?></h3><p>Contas inactivas</p></div>
            <i class="bi bi-person-slash small-box-icon" style="font-size:4rem"></i>
            <a href="<?= url('/admin/users?status=inactive') ?>" class="small-box-footer link-dark link-underline-opacity-0 link-underline-opacity-50-hover">
                Ver <i class="bi bi-link-45deg"></i>
            </a>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box text-bg-danger">
            <div class="inner"><h3><?= (int)$stats['roles_total'] ?></h3><p>Perfis</p></div>
            <i class="bi bi-shield-lock small-box-icon" style="font-size:4rem"></i>
            <a href="<?= url('/admin/roles') ?>" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
                Ver <i class="bi bi-link-45deg"></i>
            </a>
        </div>
    </div>
</div>