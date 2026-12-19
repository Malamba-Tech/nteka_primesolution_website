<h1 class="h4 mb-1">Entrar no painel</h1>
<p class="text-body-secondary mb-4">Utilize o e-mail e a palavra-passe da sua conta de colaborador.</p>

<?php if ($msg = error('login')): ?>
    <div class="alert alert-danger" role="alert"><?= e($msg) ?></div>
<?php endif; ?>

<form method="post" action="<?= url('/login') ?>" novalidate>
    <?= csrf_field() ?>

    <div class="mb-3">
        <label for="email" class="form-label">E-mail</label>
        <input type="email" id="email" name="email" class="form-control <?= invalid('email') ?>"
               value="<?= e(old('email')) ?>" autocomplete="username" required autofocus>
        <div class="invalid-feedback"><?= e(error('email')) ?></div>
    </div>

    <div class="mb-4">
        <label for="password" class="form-label">Palavra-passe</label>
        <input type="password" id="password" name="password" class="form-control <?= invalid('password') ?>"
               autocomplete="current-password" required>
        <div class="invalid-feedback"><?= e(error('password')) ?></div>
            <p class="text-end mb-4"><a href="<?= url('/forgot-password') ?>">Esqueci-me da palavra-passe</a></p>

    </div>

    <button type="submit" class="btn btn-primary w-100">Entrar</button>
</form>
