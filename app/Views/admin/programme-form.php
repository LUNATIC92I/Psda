<div class="dhead">
  <div><span class="label">Programme</span><h1>Nouvelle formation</h1><p>La formation est créée en brouillon. Elle ne sera visible des candidats et des étudiants qu'après validation par la direction académique puis publication.</p></div>
  <div class="dhead__actions"><a class="btn btn--small" href="<?= e(url('/admin/formations')) ?>">Retour</a></div>
</div>
<section class="panel">
  <form method="post" action="<?= e(url('/admin/formations')) ?>" data-validate>
    <?= csrf_field() ?>
    <?= App\Core\View::partial('admin/_programme-fields', ['c' => $c, 'staff' => $staff, 'deps' => $deps, 'disabled' => false]) ?>
    <div class="row-actions form-foot"><a class="btn btn--small" href="<?= e(url('/admin/formations')) ?>">Annuler</a><button class="btn btn--small btn--solid" type="submit">Créer la formation</button></div>
  </form>
</section>
