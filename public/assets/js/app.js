// 1) Confirmação simples antes de submeter formulários sensíveis.
//    Uso: <form method="post" data-confirm="Tem a certeza?">
document.addEventListener('submit', function (event) {
    const message = event.target.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

// 2) Modal de confirmação reutilizável (partials/confirm_modal.php).
//    O botão que abre o modal fornece o destino e os textos através de atributos data-*.
(function () {
    const modal = document.getElementById('confirmModal');
    if (!modal) { return; }

    modal.addEventListener('show.bs.modal', function (event) {
        const trigger = event.relatedTarget;
        if (!trigger) { return; }

        modal.querySelector('form').action = trigger.dataset.action || '';
        modal.querySelector('#confirmReturn').value = trigger.dataset.return || '';
        modal.querySelector('#confirmModalTitle').textContent = trigger.dataset.title || 'Confirmar';
        modal.querySelector('#confirmModalMessage').textContent = trigger.dataset.message || '';

        const button = modal.querySelector('#confirmModalButton');
        button.textContent = trigger.dataset.confirmLabel || 'Confirmar';
        button.className = 'btn btn-' + (trigger.dataset.variant || 'primary');
    });
})();

// 3) Matriz de permissões: o botão "Todas" marca ou desmarca a linha (ignora caixas bloqueadas).
document.addEventListener('click', function (event) {
    const button = event.target.closest('[data-check-row]');
    if (!button) { return; }

    const boxes = Array.from(button.closest('tr').querySelectorAll('input[type="checkbox"]:not(:disabled)'));
    const allChecked = boxes.every(function (box) { return box.checked; });
    boxes.forEach(function (box) { box.checked = !allChecked; });
});
