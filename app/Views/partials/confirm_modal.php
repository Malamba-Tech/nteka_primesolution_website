<?php
/**
 * Modal de confirmação reutilizável. Os botões que o abrem definem:
 *   data-bs-toggle="modal" data-bs-target="#confirmModal"
 *   data-action (URL do POST), data-title, data-message, data-confirm-label, data-variant (danger|success), data-return
 * O preenchimento é feito em public/assets/js/app.js.
 */
?>
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="" class="modal-content" id="confirmForm">
            <?= csrf_field() ?>
            <input type="hidden" name="return" id="confirmReturn" value="">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="confirmModalTitle">Confirmar</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0" id="confirmModalMessage"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" id="confirmModalButton">Confirmar</button>
            </div>
        </form>
    </div>
</div>
