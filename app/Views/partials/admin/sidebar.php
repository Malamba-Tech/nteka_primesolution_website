<aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="<?= url('/admin') ?>" class="brand-link">
            <img src="<?= asset('admin/assets/img/AdminLTELogo.png') ?>" alt="" class="brand-image opacity-75 shadow">
            <span class="brand-text fw-light">N'teka Prime</span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-2" aria-label="Navegação principal">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false" id="navigation">

                <li class="nav-item">
                    <a href="<?= url('/admin') ?>" class="nav-link <?= is_active('/admin', false) ? 'active' : '' ?>">
                        <i class="nav-icon bi bi-speedometer"></i>
                        <p>Dashboard</p>
                    </a>
                </li>

                <?php
                $temUtilizadores = can('users.consultar') || can('roles.consultar') || can('permissions.consultar');
                $abertoUtilizadores = is_active('/admin/users') || is_active('/admin/roles') || is_active('/admin/permissions');
                if ($temUtilizadores): ?>
                <li class="nav-item <?= $abertoUtilizadores ? 'menu-open' : '' ?>">
                    <a href="#" class="nav-link <?= $abertoUtilizadores ? 'active' : '' ?>">
                        <i class="nav-icon bi bi-people"></i>
                        <p>Utilizadores <i class="nav-arrow bi bi-chevron-right"></i></p>
                    </a>
                    <ul class="nav nav-treeview">
                        <?php if (can('users.consultar')): ?>
                        <li class="nav-item">
                            <a href="<?= url('/admin/users') ?>" class="nav-link <?= is_active('/admin/users') ? 'active' : '' ?>">
                                <i class="nav-icon bi bi-circle"></i><p>Contas</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if (can('roles.consultar')): ?>
                        <li class="nav-item">
                            <a href="<?= url('/admin/roles') ?>" class="nav-link <?= is_active('/admin/roles') ? 'active' : '' ?>">
                                <i class="nav-icon bi bi-circle"></i><p>Perfis</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if (can('permissions.consultar')): ?>
                        <li class="nav-item">
                            <a href="<?= url('/admin/permissions') ?>" class="nav-link <?= is_active('/admin/permissions') ? 'active' : '' ?>">
                                <i class="nav-icon bi bi-circle"></i><p>Permissões</p>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <?php if (can('activity.consultar')): ?>
                <li class="nav-item">
                    <a href="<?= url('/admin/activity') ?>" class="nav-link <?= is_active('/admin/activity') ? 'active' : '' ?>">
                        <i class="nav-icon bi bi-clock-history"></i>
                        <p>Auditoria</p>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php if (can('institutional.consultar') || can('team.consultar')): ?>
                <li class="nav-item <?= (is_active('/admin/institutional') || is_active('/admin/team')) ? 'menu-open' : '' ?>">
                    <a href="#" class="nav-link <?= (is_active('/admin/institutional') || is_active('/admin/team')) ? 'active' : '' ?>">
                        <i class="nav-icon bi bi-building"></i><p>Institucional <i class="nav-arrow bi bi-chevron-right"></i></p>
                    </a>
                    <ul class="nav nav-treeview">
                        <?php if (can('institutional.consultar')): ?><li class="nav-item"><a href="<?= url('/admin/institutional') ?>" class="nav-link <?= is_active('/admin/institutional') ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Sobre a Empresa</p></a></li><?php endif; ?>
                        <?php if (can('team.consultar')): ?><li class="nav-item"><a href="<?= url('/admin/team') ?>" class="nav-link <?= is_active('/admin/team') ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Equipa</p></a></li><?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>


                <!-- Os restantes módulos (M03 a M11) entram aqui, cada um com o seu can() -->
            </ul>
        </nav>
    </div>
</aside>