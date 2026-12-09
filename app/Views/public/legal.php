<header class="page-head">
  <div class="wrap">
    <nav class="crumbs" aria-label="Fil d'Ariane"><a href="<?= e(url('/')) ?>">Accueil</a><span>/</span><span>Informations</span></nav>
    <h1 class="h1"><?= e($title) ?></h1>
  </div>
</header>
<section class="sec sec--tight">
  <div class="wrap module-layout">
    <div class="module-layout__main prose">
      <?= App\Core\View::partial('public/legal/' . $slug) ?>
    </div>
    <aside class="module-layout__side">
      <dl class="facts"><dt>Informations</dt><dd><?php foreach ($pages as $s => $t): ?><a href="<?= e(url('/informations/' . $s)) ?>"><?= e($t) ?></a><br><?php endforeach; ?></dd></dl>
    </aside>
  </div>
</section>
