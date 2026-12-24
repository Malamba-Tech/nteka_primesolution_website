<!-- flash.php: ajusta às chaves que o teu Session usa -->
 <?php
use App\Core\Session;

$types = ['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'];
foreach ($types as $key => $class):
    if ($message = Session::flashed($key)): ?>
        <div class="alert alert-<?= $class ?> alert-dismissible fade show" role="alert">
            <?= e($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endif;
endforeach;

