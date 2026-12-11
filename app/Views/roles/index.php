<?php
/** @var array $roles @var int $totalPermissions */
$returnTo = '/admin/roles';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <p class="text-body-secondary mb-0">Os perfis agrupam permissões e são atribuídos aos utilizadores.</p>
    <?php if (can('roles.criar')): ?>
        <a class="btn btn-primary" href="<?= url('/admin/roles/create') ?>"><i class="bi bi-plus-lg me-1"></i>Novo perfil</a>
    <?php endif; ?>
</div>

<div class="panel p-0">
    <?php if (!$roles): ?>
        <div class="p-4 text-center text-body-secondary">Ainda não existem perfis.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th scope="col">Nome</th>
                        <th scope="col">Descrição</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Permissões</th>
                        <th scope="col">Utilizadores</th>
                        <th scope="col" class="text-end">Acções</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($roles as $r):
                    $id = (int) $r['id'];
                    $isSystem = (int) $r['is_system'] === 1;
                ?>
                    <tr>
                        <td class="fw-semibold">
                            <?= e($r['name']) ?>
                            <?php if ($isSystem): ?><span class="badge text-bg-light border ms-1">Sistema</span><?php endif; ?>
                        </td>
                        <td><?= e($r['description'] ?: '—') ?></td>
                        <td><?= \App\Core\View::partial('partials/status_badge', ['status' => $r['status']]) ?></td>
                        <td><?= (int) $r['permissions_count'] ?> de <?= (int) $totalPermissions ?></td>
                        <td>
                            <?php if (can('users.consultar') && (int) $r['users_count'] > 0): ?>
                                <a href="<?= url('/admin/users?role_id=' . $id) ?>"><?= (int) $r['users_count'] ?></a>
                            <?php else: ?>
                                <?= (int) $r['users_count'] ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex justify-content-end gap-1">
                                <?php if (can('roles.editar')): ?>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= url("/admin/roles/{$id}/edit") ?>">Editar</a>
                                <?php endif; ?>

                                <?php if ($r['status'] === 'active' && can('roles.desactivar') && !$isSystem): ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal" data-bs-target="#confirmModal"
                                            data-action="<?= url("/admin/roles/{$id}/deactivate") ?>"
                                            data-return="<?= e($returnTo) ?>"
                                            data-variant="danger"
                                            data-title="Desactivar perfil"
                                            data-confirm-label="Desactivar"
                                            data-message="<?= e("O perfil {$r['name']} deixa de poder ser atribuído. Só é possível desactivar se nenhuma conta activa ficar sem perfil válido.") ?>">
                                        Desactivar
                                    </button>
                                <?php elseif ($r['status'] === 'inactive' && can('roles.activar')): ?>
                                    <button type="button" class="btn btn-sm btn-outline-success"
                                            data-bs-toggle="modal" data-bs-target="#confirmModal"
                                            data-action="<?= url("/admin/roles/{$id}/activate") ?>"
                                            data-return="<?= e($returnTo) ?>"
                                            data-variant="success"
                                            data-title="Activar perfil"
                                            data-confirm-label="Activar"
                                            data-message="<?= e("O perfil {$r['name']} volta a poder ser atribuído a utilizadores.") ?>">
                                        Activar
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?= \App\Core\View::partial('partials/confirm_modal') ?>
