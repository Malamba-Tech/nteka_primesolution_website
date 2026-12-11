<?php
/**
 * Paginação Bootstrap. Uso na View:
 *   <?= \App\Core\View::partial('partials/pagination', ['pagination' => $users]) ?>
 * Mantém a pesquisa e os filtros na query string.
 * @var array $pagination resultado de Model::paginate()
 */
if (($pagination['last_page'] ?? 1) <= 1) {
    if (!empty($pagination['total'])) {
        echo '<p class="small text-body-secondary mb-0">' . (int) $pagination['total'] . ' registo(s).</p>';
    }
    return;
}

$query = $_GET;
$link = static function (int $page) use ($query): string {
    $query['page'] = $page;
    return url(current_path()) . '?' . http_build_query($query);
};
$current = $pagination['page'];
$last = $pagination['last_page'];
$start = max(1, $current - 2);
$end = min($last, $current + 2);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <p class="small text-body-secondary mb-0">
        A mostrar <?= (int) $pagination['from'] ?>–<?= (int) $pagination['to'] ?> de <?= (int) $pagination['total'] ?>
    </p>
    <nav aria-label="Paginação">
        <ul class="pagination pagination-sm mb-0">
            <li class="page-item <?= $current <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= e($link($current - 1)) ?>" aria-label="Anterior">&lsaquo;</a>
            </li>
            <?php for ($i = $start; $i <= $end; $i++): ?>
                <li class="page-item <?= $i === $current ? 'active' : '' ?>">
                    <a class="page-link" href="<?= e($link($i)) ?>" <?= $i === $current ? 'aria-current="page"' : '' ?>><?= $i ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?= $current >= $last ? 'disabled' : '' ?>">
                <a class="page-link" href="<?= e($link($current + 1)) ?>" aria-label="Seguinte">&rsaquo;</a>
            </li>
        </ul>
    </nav>
</div>
