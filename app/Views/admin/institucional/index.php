<?php declare(strict_types=1); ?>
<main class="container-fluid py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div><h1 class="h3 mb-1">Gestão Institucional</h1><p class="text-muted mb-0">Gerir apresentação, história, missão, visão e valores da empresa.</p></div>
    <?php if (can('institutional.editar')): ?><a class="btn btn-primary" href="<?= url('/admin/institutional/edit') ?>"><i class="bi bi-pencil-square me-1"></i> Editar informações</a><?php endif; ?>
  </div>
  <?php if (!$company): ?><div class="alert alert-info">Ainda não existem informações institucionais. Crie o registo para começar.</div>
  <?php else: ?>
    <div class="card border-0 shadow-sm"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between gap-2"><div><h2 class="h4 mb-1"><?= e($company['name']) ?></h2><span class="badge text-bg-<?= $company['published_at'] ? 'success' : 'secondary' ?>"><?= $company['published_at'] ? 'Publicado' : 'Não publicado' ?></span></div><small class="text-muted">Última actualização: <?= e(format_datetime($company['updated_at'] ?? null)) ?></small></div>
      <hr><div class="row g-3">
      <?php foreach (['presentation'=>'Apresentação','history'=>'História','mission'=>'Missão','vision'=>'Visão','values_text'=>'Valores','differentiators'=>'Diferenciais'] as $field=>$label): if (!empty($company[$field])): ?><div class="col-md-6"><h3 class="h6 fw-bold"><?= e($label) ?></h3><p class="mb-0"><?= nl2br(e($company[$field])) ?></p></div><?php endif; endforeach; ?>
      </div>
      <div class="d-flex flex-wrap gap-2 mt-4">
        <?php if (can('institutional.publicar') && empty($company['published_at'])): ?><form method="post" action="<?= url('/admin/institutional/publish') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$company['id'] ?>"><button class="btn btn-success">Publicar</button></form><?php elseif (can('institutional.publicar')): ?><form method="post" action="<?= url('/admin/institutional/unpublish') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$company['id'] ?>"><button class="btn btn-outline-warning">Ocultar</button></form><?php endif; ?>
        <a class="btn btn-outline-secondary" href="<?= url('/admin/team') ?>">Gerir equipa</a>
      </div>
    </div></div>
  <?php endif; ?>
  <?php if (!empty($history)): ?><div class="card border-0 shadow-sm mt-4"><div class="card-header bg-white fw-semibold">Histórico de alterações</div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Data</th><th>Operação</th><th>Responsável</th></tr></thead><tbody><?php foreach($history as $item): ?><tr><td><?= e(format_datetime($item['created_at'])) ?></td><td><?= e($item['action']) ?></td><td><?= e($item['actor_name'] ?? 'Sistema') ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
</main>
