<?php
/** @var array $matrix @var array $roleMap */
$moduleLabels = (array) config('permissions.modules', []);
$opLabels = (array) config('permissions.operations', []);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-body-secondary mb-0">Operações disponíveis em cada módulo e os perfis que as têm.</p>
    <?php if (can('roles.editar')): ?>
        <a class="btn btn-outline-secondary" href="<?= url('/admin/roles') ?>">Atribuir nos perfis</a>
    <?php endif; ?>
</div>

<?php foreach ($matrix['modules'] as $module => $cells): ?>
    <section class="panel p-0 mb-3">
        <h2 class="h6 px-3 pt-3 mb-2"><?= e($moduleLabels[$module] ?? ucfirst($module)) ?></h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Operação</th>
                        <th scope="col">Código</th>
                        <th scope="col">Descrição</th>
                        <th scope="col">Perfis com esta permissão</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($matrix['operations'] as $op): if (!isset($cells[$op])) { continue; } $p = $cells[$op]; ?>
                    <tr>
                        <td class="fw-semibold"><?= e($opLabels[$op] ?? ucfirst($op)) ?></td>
                        <td><code><?= e($p['code']) ?></code></td>
                        <td><?= e($p['description'] ?: $p['name']) ?></td>
                        <td>
                            <?php foreach ($roleMap[(int) $p['id']] ?? [] as $r): ?>
                                <span class="badge <?= $r['status'] === 'active' ? 'text-bg-light border' : 'text-bg-secondary' ?> me-1"><?= e($r['name']) ?></span>
                            <?php endforeach; ?>
                            <?php if (empty($roleMap[(int) $p['id']])): ?><span class="text-body-secondary">Nenhum</span><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endforeach; ?>
