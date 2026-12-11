<?php
/**
 * Matriz módulo × operação (checkboxes name="permission_ids[]").
 * @var array $matrix        de Permission::getMatrix()
 * @var array $checked       IDs seleccionados
 * @var array $locked        IDs obrigatórios (marcados e bloqueados; o servidor volta a juntá-los)
 * @var array $notGrantable  IDs que o utilizador autenticado não pode conceder
 */
$moduleLabels = (array) config('permissions.modules', []);
$opLabels = (array) config('permissions.operations', []);
$checked = array_map('intval', $checked);
?>
<div class="table-responsive">
    <table class="table table-sm align-middle text-center mb-0">
        <thead class="table-light">
            <tr>
                <th scope="col" class="text-start">Módulo</th>
                <?php foreach ($matrix['operations'] as $op): ?>
                    <th scope="col"><?= e($opLabels[$op] ?? ucfirst($op)) ?></th>
                <?php endforeach; ?>
                <th scope="col" class="text-end"><span class="visually-hidden">Atalho</span></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($matrix['modules'] as $module => $cells): $moduleLabel = $moduleLabels[$module] ?? ucfirst($module); ?>
            <tr>
                <th scope="row" class="text-start fw-semibold"><?= e($moduleLabel) ?></th>
                <?php foreach ($matrix['operations'] as $op): ?>
                    <?php if (!isset($cells[$op])): ?>
                        <td class="text-body-tertiary" aria-hidden="true">—</td>
                    <?php else:
                        $perm = $cells[$op];
                        $pid = (int) $perm['id'];
                        $isLocked = in_array($pid, $locked, true);
                        $isChecked = $isLocked || in_array($pid, $checked, true);
                        $isDisabled = $isLocked || (!$isChecked && in_array($pid, $notGrantable, true));
                        $hint = $isLocked ? 'Obrigatória para o perfil Administrador' : ($isDisabled ? 'Não pode conceder uma permissão que não possui' : $perm['name']);
                    ?>
                        <td>
                            <input class="form-check-input" type="checkbox" name="permission_ids[]" value="<?= $pid ?>"
                                   <?= $isChecked ? 'checked' : '' ?> <?= $isDisabled ? 'disabled' : '' ?>
                                   title="<?= e($hint) ?>" aria-label="<?= e($moduleLabel . ' – ' . ($opLabels[$op] ?? $op)) ?>">
                        </td>
                    <?php endif; ?>
                <?php endforeach; ?>
                <td class="text-end">
                    <button type="button" class="btn btn-sm btn-link py-0" data-check-row>Todas</button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p class="form-text mt-2 mb-0">Ao escolher uma operação num módulo, a permissão Consultar desse módulo é incluída automaticamente.</p>
