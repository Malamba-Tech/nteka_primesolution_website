<?php
$slides = $slides ?? [
    ['img' => 'site/img/hero-carousel/hero-carousel-1.jpg', 'titulo' => "Bem-vindo à N'teka Prime Solution",
     'texto' => 'Soluções profissionais para o seu negócio, com qualidade e compromisso.'],
    ['img' => 'site/img/hero-carousel/hero-carousel-2.jpg', 'titulo' => 'Serviços e produtos à sua medida',
     'texto' => 'Conheça o que oferecemos e peça já o seu orçamento.'],
    ['img' => 'site/img/hero-carousel/hero-carousel-3.jpg', 'titulo' => 'Projectos que falam por nós',
     'texto' => 'Veja alguns dos trabalhos que realizámos para os nossos clientes.'],
];

$services = $services ?? [
    ['icon' => 'bi-activity',               'cor' => 'item-cyan',   'nome' => 'Serviço 1', 'desc' => 'Descrição breve do serviço.'],
    ['icon' => 'bi-broadcast',              'cor' => 'item-orange', 'nome' => 'Serviço 2', 'desc' => 'Descrição breve do serviço.'],
    ['icon' => 'bi-easel',                  'cor' => 'item-teal',   'nome' => 'Serviço 3', 'desc' => 'Descrição breve do serviço.'],
    ['icon' => 'bi-bounding-box-circles',   'cor' => 'item-red',    'nome' => 'Serviço 4', 'desc' => 'Descrição breve do serviço.'],
    ['icon' => 'bi-calendar4-week',         'cor' => 'item-indigo', 'nome' => 'Serviço 5', 'desc' => 'Descrição breve do serviço.'],
    ['icon' => 'bi-chat-square-text',       'cor' => 'item-pink',   'nome' => 'Serviço 6', 'desc' => 'Descrição breve do serviço.'],
];

// 'filtro' tem de ser filter-app / filter-product / filter-branding (classes que o Isotope usa)
$projects = $projects ?? [
    ['img' => 'masonry-portfolio-1.jpg', 'nome' => 'Projecto 1', 'cat' => 'Categoria A', 'filtro' => 'filter-app'],
    ['img' => 'masonry-portfolio-2.jpg', 'nome' => 'Projecto 2', 'cat' => 'Categoria B', 'filtro' => 'filter-product'],
    ['img' => 'masonry-portfolio-3.jpg', 'nome' => 'Projecto 3', 'cat' => 'Categoria C', 'filtro' => 'filter-branding'],
    ['img' => 'masonry-portfolio-4.jpg', 'nome' => 'Projecto 4', 'cat' => 'Categoria A', 'filtro' => 'filter-app'],
    ['img' => 'masonry-portfolio-5.jpg', 'nome' => 'Projecto 5', 'cat' => 'Categoria B', 'filtro' => 'filter-product'],
    ['img' => 'masonry-portfolio-6.jpg', 'nome' => 'Projecto 6', 'cat' => 'Categoria C', 'filtro' => 'filter-branding'],
];
?>

<!-- Hero -->
<section id="hero" class="hero section dark-background">
  <div id="hero-carousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="5000">

    <?php foreach ($slides as $i => $s): ?>
    <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
      <img src="<?= asset($s['img']) ?>" alt="">
      <div class="container">
        <h2><?= e($s['titulo']) ?></h2>
        <p><?= e($s['texto']) ?></p>
        <a href="<?= url('/') ?>#about" class="btn-get-started">Saber mais</a>
      </div>
    </div>
    <?php endforeach; ?>

    <a class="carousel-control-prev" href="#hero-carousel" role="button" data-bs-slide="prev">
      <span class="carousel-control-prev-icon bi bi-chevron-left" aria-hidden="true"></span>
    </a>
    <a class="carousel-control-next" href="#hero-carousel" role="button" data-bs-slide="next">
      <span class="carousel-control-next-icon bi bi-chevron-right" aria-hidden="true"></span>
    </a>
    <ol class="carousel-indicators"></ol>

  </div>
</section>

<!-- Sobre Nós (conteúdo virá do M03) -->
<section id="about" class="about section">
  <div class="container">
    <div class="row position-relative">
      <div class="col-lg-7 about-img" data-aos="zoom-out" data-aos-delay="200">
        <img src="<?= asset('site/img/about.jpg') ?>" alt="">
      </div>
      <div class="col-lg-7" data-aos="fade-up" data-aos-delay="100">
        <h2 class="inner-title">Sobre a N'teka Prime Solution</h2>
        <div class="our-story">
          <h3>A nossa história</h3>
          <p>Texto institucional provisório. Será gerido pelo módulo de Gestão Institucional.</p>
          <ul>
            <li><i class="bi bi-check-circle"></i> <span>Qualidade nos serviços</span></li>
            <li><i class="bi bi-check-circle"></i> <span>Compromisso com o cliente</span></li>
            <li><i class="bi bi-check-circle"></i> <span>Soluções à medida</span></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Serviços (virão do M04) -->
<section id="services" class="services section light-background">
  <div class="container section-title" data-aos="fade-up">
    <h2>Serviços</h2>
    <p>O que fazemos por si</p>
  </div>
  <div class="container">
    <div class="row gy-4">
      <?php foreach ($services as $i => $sv): ?>
      <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="<?= 100 * ($i + 1) ?>">
        <div class="service-item <?= e($sv['cor']) ?> position-relative">
          <div class="icon">
            <svg width="100" height="100" viewBox="0 0 600 600" xmlns="http://www.w3.org/2000/svg">
              <path stroke="none" stroke-width="0" fill="#f5f5f5" d="M300,521.0016835830174C376.1290562159157,517.8887921683347,466.0731472004068,529.7835943286574,510.70327084640275,468.03025145048787C554.3714126377745,407.6079735673963,508.03601936045806,328.9844924480964,491.2728898941984,256.3432110539036C474.5976632858925,184.082847569629,479.9380746630129,96.60480741107993,416.23090153303,58.64404602377083C348.86323505073057,18.502131276798302,261.93793281208167,40.57373210992963,193.5410806939664,78.93577620505333C130.42746243093433,114.334589627462,98.30271207620316,179.96522072025542,76.75703585869454,249.04625023123273C51.97151888228291,328.5150500222984,13.704378332031375,421.85034740162234,66.52175969318436,486.19268352777647C119.04800174914682,550.1803526380478,217.28368757567262,524.383925680826,300,521.0016835830174"></path>
            </svg>
            <i class="bi <?= e($sv['icon']) ?>"></i>
          </div>
          <a href="#" class="stretched-link"><h3><?= e($sv['nome']) ?></h3></a>
          <p><?= e($sv['desc']) ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Portfólio (virá do M06) -->
<section id="portfolio" class="portfolio section">
  <div class="container section-title" data-aos="fade-up">
    <h2>Portfólio</h2>
    <p>Alguns dos nossos trabalhos</p>
  </div>

  <div class="container">
    <div class="isotope-layout" data-default-filter="*" data-layout="masonry" data-sort="original-order">

      <ul class="portfolio-filters isotope-filters" data-aos="fade-up" data-aos-delay="100">
        <li data-filter="*" class="filter-active">Todos</li>
        <li data-filter=".filter-app">Categoria A</li>
        <li data-filter=".filter-product">Categoria B</li>
        <li data-filter=".filter-branding">Categoria C</li>
      </ul>

      <div class="row gy-4 isotope-container" data-aos="fade-up" data-aos-delay="200">
        <?php foreach ($projects as $p): $img = asset('site/img/masonry-portfolio/' . $p['img']); ?>
        <div class="col-lg-4 col-md-6 portfolio-item isotope-item <?= e($p['filtro']) ?>">
          <img src="<?= $img ?>" class="img-fluid" alt="<?= e($p['nome']) ?>">
          <div class="portfolio-info">
            <h4><?= e($p['nome']) ?></h4>
            <p><?= e($p['cat']) ?></p>
            <a href="<?= $img ?>" title="<?= e($p['nome']) ?>" data-gallery="portfolio-gallery" class="glightbox preview-link"><i class="bi bi-zoom-in"></i></a>
            <a href="#" title="Detalhes" class="details-link"><i class="bi bi-link-45deg"></i></a>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

    </div>
  </div>
</section>