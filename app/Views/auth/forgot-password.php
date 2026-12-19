<h1 class="h4 mb-1">Recuperar palavra-passe</h1>
<p class="text-body-secondary mb-4">Indique o e-mail da sua conta. Se estiver registado, enviamos as instruções para definir uma nova palavra-passe.</p>

<form method="post" action="<?= url('/forgot-password') ?>" novalidate>
    <?= csrf_field() ?>

    <div class="mb-4">
        <label for="email" class="form-label">E-mail</label>
        <input type="email" id="email" name="email" class="form-control <?= invalid('email') ?>"
               value="<?= e(old('email')) ?>" autocomplete="username" required autofocus>
        <div class="invalid-feedback"><?= e(error('email')) ?></div>
    </div>

    <button type="submit" class="btn btn-primary w-100">Enviar instruções</button>
</form>

<p class="text-center mt-3 mb-0"><a href="<?= url('/login') ?>">Voltar ao início de sessão</a></p>
