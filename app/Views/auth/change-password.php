<?php /** @var string $hint */ ?>
<div class="row">
    <div class="col-lg-6 col-xl-5">
        <div class="card card-primary card-outline">
            <div class="card-header"><h2 class="card-title">Alterar palavra-passe</h2></div>

            <form method="post" action="<?= url('/account/change-password') ?>" novalidate>
                <?= csrf_field() ?>
                <div class="card-body">
                    <p class="text-body-secondary">Por segurança, confirme a palavra-passe actual. Depois de alterada, as outras sessões abertas com esta conta são terminadas.</p>

                    <div class="mb-3">
                        <?= \App\Core\View::partial('partials/password_input', [
                            'id' => 'current_password', 'name' => 'current_password', 'label' => 'Palavra-passe actual', 'autocomplete' => 'current-password',
                        ]) ?>
                    </div>
                    <div class="mb-3">
                        <?= \App\Core\View::partial('partials/password_input', [
                            'id' => 'password', 'name' => 'password', 'label' => 'Nova palavra-passe', 'hint' => $hint,
                        ]) ?>
                    </div>
                    <div class="mb-1">
                        <?= \App\Core\View::partial('partials/password_input', [
                            'id' => 'password_confirmation', 'name' => 'password_confirmation', 'label' => 'Confirmar nova palavra-passe',
                        ]) ?>
                    </div>
                </div>

                <div class="card-footer d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Guardar alterações</button>
                    <a href="<?= url('/admin') ?>" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>
