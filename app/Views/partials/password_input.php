<?php
/**
 * Campo de palavra-passe com botão Mostrar/Ocultar (Bootstrap).
 * @var string      $id
 * @var string      $name
 * @var string      $label
 * @var string|null $autocomplete  (omissão: new-password)
 * @var string|null $hint          texto de ajuda
 */
$autocomplete = $autocomplete ?? 'new-password';
$hint = $hint ?? null;
?>
<label for="<?= e($id) ?>" class="form-label"><?= e($label) ?></label>
<div class="input-group has-validation">
    <input type="password" id="<?= e($id) ?>" name="<?= e($name) ?>" required autocomplete="<?= e($autocomplete) ?>"
           class="form-control <?= invalid($name) ?>">
    <button type="button" class="btn btn-outline-secondary" data-toggle-password="#<?= e($id) ?>"
            aria-label="Mostrar palavra-passe" aria-pressed="false">Mostrar</button>
    <div class="invalid-feedback"><?= e(error($name)) ?></div>
</div>
<?php if ($hint): ?><div class="form-text"><?= e($hint) ?></div><?php endif; ?>
<?php if (!defined('PASSWORD_TOGGLE_JS')): define('PASSWORD_TOGGLE_JS', true); ?>
<script>
document.addEventListener('click', function (event) {
    var button = event.target.closest('[data-toggle-password]');
    if (!button) { return; }
    var input = document.querySelector(button.getAttribute('data-toggle-password'));
    if (!input) { return; }
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Ocultar' : 'Mostrar';
    button.setAttribute('aria-pressed', show ? 'true' : 'false');
    button.setAttribute('aria-label', show ? 'Ocultar palavra-passe' : 'Mostrar palavra-passe');
});
</script>
<?php endif; ?>
