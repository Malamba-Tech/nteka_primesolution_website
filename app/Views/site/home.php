
<?php
$company = $company ?? null;
$team = $team ?? [];

$name = $company['name'] ?? "N'teka Prime Solution";
$presentation = $company['presentation'] ?? '';
$history = $company['history'] ?? '';
$mission = $company['mission'] ?? '';
$vision = $company['vision'] ?? '';
$values = $company['values_text'] ?? '';
$differentiators = $company['differentiators'] ?? '';

$valuesList = preg_split('/\r\n|\r|\n/', $values);
$valuesList = array_filter(array_map('trim', $valuesList));
?>

<!-- HERO -->
<section id="hero" class="hero section dark-background">

    <div id="hero-carousel"
         class="carousel slide carousel-fade"
         data-bs-ride="carousel">

        <div class="carousel-item active">

            <div class="container">

                <h2><?= e($name) ?></h2>

                <?php if ($presentation): ?>
                    <p><?= nl2br(e($presentation)) ?></p>
                <?php endif; ?>

                <a href="#about" class="btn-get-started">
                    Saber mais
                </a>

            </div>

        </div>

    </div>

</section>


<!-- SOBRE A INSTITUIÇÃO -->
<?php if ($history || $presentation): ?>

<section id="about" class="about section">

    <div class="container">

        <div class="row position-relative">

            <div class="col-lg-12" data-aos="fade-up">

                <h2 class="inner-title">
                    Sobre <?= e($name) ?>
                </h2>

                <div class="our-story">

                    <h3>A nossa história</h3>

                    <?php if ($history): ?>
                        <p><?= nl2br(e($history)) ?></p>
                    <?php else: ?>
                        <p><?= nl2br(e($presentation)) ?></p>
                    <?php endif; ?>

                    <?php if ($differentiators): ?>

                        <h4>Os nossos diferenciais</h4>

                        <p>
                            <?= nl2br(e($differentiators)) ?>
                        </p>

                    <?php endif; ?>

                    <a href="<?= url('/sobre') ?>"
                       class="btn btn-outline-dark">
                        Saiba mais
                    </a>

                </div>

            </div>

        </div>

    </div>

</section>

<?php endif; ?>


<!-- MISSÃO, VISÃO E VALORES -->
<?php if ($mission || $vision || $values): ?>

<section id="identity" class="services section light-background">

    <div class="container section-title">

        <h2>Identidade Institucional</h2>

        <p>Conheça os princípios que orientam <?= e($name) ?>.</p>

    </div>

    <div class="container">

        <div class="row gy-4">

            <?php if ($mission): ?>

            <div class="col-lg-4 col-md-6">

                <div class="service-item item-cyan position-relative">

                    <div class="icon">
                        <i class="bi bi-bullseye"></i>
                    </div>

                    <h3>Missão</h3>

                    <p><?= nl2br(e($mission)) ?></p>

                </div>

            </div>

            <?php endif; ?>


            <?php if ($vision): ?>

            <div class="col-lg-4 col-md-6">

                <div class="service-item item-teal position-relative">

                    <div class="icon">
                        <i class="bi bi-eye"></i>
                    </div>

                    <h3>Visão</h3>

                    <p><?= nl2br(e($vision)) ?></p>

                </div>

            </div>

            <?php endif; ?>


            <?php if ($valuesList): ?>

            <div class="col-lg-4 col-md-6">

                <div class="service-item item-orange position-relative">

                    <div class="icon">
                        <i class="bi bi-heart"></i>
                    </div>

                    <h3>Os nossos valores</h3>

                    <ul>
                        <?php foreach ($valuesList as $value): ?>
                            <li><?= e($value) ?></li>
                        <?php endforeach; ?>
                    </ul>

                </div>

            </div>

            <?php endif; ?>

        </div>

    </div>

</section>

<?php endif; ?>


<!-- EQUIPA -->
<?php if (!empty($team)): ?>

<section id="team" class="team section">

    <div class="container section-title" data-aos="fade-up">
        <h2>A Nossa Equipa</h2>
        <p>Conheça os profissionais que fazem parte da nossa instituição.</p>
    </div>

    <div class="container">

        <div class="row justify-content-center gy-5">

            <?php foreach ($team as $member): ?>

                <?php
                $memberName = trim($member['name'] ?? 'Membro');

                $words = preg_split('/\s+/', $memberName);
                $initials = mb_strtoupper(
                    mb_substr($words[0] ?? 'M', 0, 1, 'UTF-8') .
                    mb_substr($words[count($words) - 1] ?? '', 0, 1, 'UTF-8'),
                    'UTF-8'
                );

                $photo = !empty($member['photo'])
                    ? asset($member['photo'])
                    : null;
                ?>

                <div class="col-lg-3 col-md-4 col-sm-6 col-6"
                     data-aos="fade-up">

                    <article class="team-circle-card">

                        <div class="team-circle-photo">

                            <?php if ($photo): ?>

                                <img
                                    src="<?= e($photo) ?>"
                                    alt="<?= e($memberName) ?>"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <div class="team-circle-initials">
                                    <?= e($initials) ?>
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="team-circle-info">

                            <h3><?= e($memberName) ?></h3>

                            <span>
                                <?= e($member['position'] ?? '') ?>
                            </span>

                        </div>

                    </article>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

</section>

<?php endif; ?>


<!-- CONTACTOS -->
<?php if (!empty($company['email']) || !empty($company['phone'])): ?>

<section id="contact" class="contact section light-background">

    <div class="container section-title">

        <h2>Contacte-nos</h2>

        <p>Entre em contacto com <?= e($name) ?>.</p>

    </div>

    <div class="container">

        <?php if (!empty($company['email'])): ?>

            <p>
                <i class="bi bi-envelope"></i>
                <?= e($company['email']) ?>
            </p>

        <?php endif; ?>

        <?php if (!empty($company['phone'])): ?>

            <p>
                <i class="bi bi-telephone"></i>
                <?= e($company['phone']) ?>
            </p>

        <?php endif; ?>

    </div>

</section>

<?php endif; ?>
