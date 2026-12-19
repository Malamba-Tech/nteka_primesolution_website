<?php /** @var string $token @var string $hint */ ?>
<h1 class="h4 mb-1">Nova palavra-passe</h1>
<p class="text-body-secondary mb-4">Escolha uma palavra-passe nova para a sua conta.</p>

<form method="post" action="<?= url('/reset-password') ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">

    <div class="mb-3">
        <?= \App\Core\View::partial('partials/password_input', ['id' => 'password', 'name' => 'password', 'label' => 'Nova palavra-passe', 'hint' => $hint]) ?>
    </div>
    <div class="mb-4">
        <?= \App\Core\View::partial('partials/password_input', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'label' => 'Confirmar nova palavra-passe']) ?>
    </div>

    <button type="submit" class="btn btn-primary w-100">Guardar nova palavra-passe</button>
</form>

<p class="text-center mt-3 mb-0"><a href="<?= url('/login') ?>">Voltar ao início de sessão</a></p>
