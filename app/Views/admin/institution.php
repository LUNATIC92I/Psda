<?php
$o = $GLOBALS['_old'] ?? [];
$v = fn (string $k) => e((string) ($o[$k] ?? $values[$k]));
$groups = [
    'Établissement' => ['legal_name', 'legal_form', 'legal_capital', 'legal_rccm', 'legal_nif', 'legal_approval'],
    'Siège et contact' => ['legal_address', 'legal_city', 'legal_country', 'legal_phone', 'legal_email'],
    'Publication du site' => ['legal_director', 'legal_host_name', 'legal_host_address'],
];
$types = ['legal_email' => 'email', 'legal_phone' => 'tel'];
?>
<div class="dhead">
  <div><span class="label">Administration</span><h1>Identité de l'établissement</h1>
    <p>Informations légales publiées dans les mentions légales, le pied de page du site et les factures. Saisissez uniquement les informations figurant sur vos documents officiels d'immatriculation.</p></div>
</div>
<?php if ($missing): ?>
<div class="alert alert--test demo-note"><strong>Informations à compléter avant la mise en production :</strong> <?= e(implode(', ', $missing)) ?>.</div>
<?php else: ?>
<div class="alert demo-note">Les informations légales obligatoires sont renseignées.</div>
<?php endif; ?>
<form method="post" action="<?= e(url('/admin/etablissement')) ?>" data-validate>
  <?= csrf_field() ?>
  <div class="cols">
    <div class="c-8">
      <section class="panel">
        <?php foreach ($groups as $legend => $keys): ?>
        <fieldset class="fset"><legend><?= e($legend) ?></legend>
          <div class="form-grid">
            <?php foreach ($keys as $k): [$label, $max, $req] = $fields[$k]; ?>
            <div class="field"><label for="in-<?= e($k) ?>"><?= e($label) ?><?= $req ? '' : ' <span class="muted small">(facultatif)</span>' ?></label><input id="in-<?= e($k) ?>" name="<?= e($k) ?>" type="<?= $types[$k] ?? 'text' ?>" value="<?= $v($k) ?>" maxlength="<?= (int) $max ?>"><?= field_error($k) ?></div>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <?php endforeach; ?>
        <div class="row-actions form-foot"><button class="btn btn--small btn--solid" type="submit">Enregistrer</button></div>
      </section>
    </div>
    <div class="c-4">
      <section class="panel">
        <div class="panel__head"><h2>Où ces informations apparaissent</h2></div>
        <ul class="list small">
          <li><a href="<?= e(url('/informations/mentions-legales')) ?>" target="_blank" rel="noopener">Mentions légales</a></li>
          <li>Pied de page du site public (siège, téléphone, adresse électronique)</li>
          <li>En-tête « Émetteur » des factures</li>
        </ul>
        <p class="field-hint">Les champs vides ne sont pas affichés au public. Chaque modification est inscrite au journal d'audit.</p>
      </section>
    </div>
  </div>
</form>
