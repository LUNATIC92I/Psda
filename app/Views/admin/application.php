<?php $docLabels = App\Services\ApplicationService::DOCUMENTS; $canDecide = in_array($app['status'], ['under_review', 'payment_pending', 'submitted'], true); ?>
<div class="dhead">
  <div><span class="label">Candidature <?= e($app['number']) ?></span><h1><?= e($app['first_name'] . ' ' . $app['last_name']) ?></h1><p><?= e($app['course_title']) ?> · reçue le <?= e(fr_date($app['created_at'], true)) ?></p></div>
  <div class="dhead__actions"><?= badge($app['status']) ?><a class="btn btn--small" href="<?= e(url('/admin/candidatures')) ?>">Retour</a></div>
</div>
<div class="cols">
  <div class="c-7">
    <section class="panel">
      <div class="panel__head"><h2>Identité et parcours</h2></div>
      <dl class="dl">
        <dt>Date de naissance</dt><dd><?= e(fr_date($app['birth_date'])) ?></dd>
        <dt>Nationalité</dt><dd><?= e($app['nationality']) ?></dd>
        <dt>Pays de résidence</dt><dd><?= e($app['country_of_residence']) ?></dd>
        <dt>E-mail</dt><dd><a href="mailto:<?= e($app['email']) ?>"><?= e($app['email']) ?></a></dd>
        <dt>Téléphone</dt><dd><?= e($app['phone']) ?></dd>
        <dt>Profession</dt><dd><?= e($app['profession']) ?><?= $app['organization'] ? ' · ' . e($app['organization']) : '' ?></dd>
        <dt>Niveau d'études</dt><dd><?= e($app['education_level']) ?></dd>
        <dt>Expérience</dt><dd><?= (int) $app['experience_years'] ?> an(s)</dd>
        <?php if ($app['experience_summary']): ?><dt>Parcours</dt><dd><?= nl2br(e($app['experience_summary'])) ?></dd><?php endif; ?>
        <dt>Consentements</dt><dd>Conditions acceptées le <?= e(fr_date($app['terms_accepted_at'], true)) ?><br>Renouvellement automatique : <?= $app['auto_renew_consent'] ? 'autorisé' : 'non autorisé (paiement manuel)' ?><br><span class="small muted">Adresse IP : <?= e($app['consent_ip']) ?></span></dd>
      </dl>
    </section>
    <section class="panel">
      <div class="panel__head"><h2>Pièces justificatives</h2></div>
      <ul class="list">
        <?php foreach ($docs as $d): ?>
        <li><span><strong><?= e($docLabels[$d['kind']]['label'] ?? $d['kind']) ?></strong><span class="small muted"> <?= e($d['original_name']) ?> · <?= e(number_format(max(1, ceil($d['size'] / 1024)), 0, ',', ' ')) ?> Ko</span></span><a class="btn btn--small" href="<?= e(url('/admin/documents/' . $d['id'])) ?>" target="_blank" rel="noopener" data-no-transition>Consulter</a></li>
        <?php endforeach; ?>
        <?php if (!$docs): ?><li class="muted">Aucun document.</li><?php endif; ?>
      </ul>
    </section>
  </div>
  <div class="c-5">
    <section class="panel panel--ink">
      <div class="panel__head"><h2>Décision</h2></div>
      <?php if ($app['reviewed_at']): ?>
        <p>Décision du <?= e(fr_date($app['reviewed_at'], true)) ?> par <?= e($app['reviewer'] ?? 'un membre de la direction') ?>.</p>
        <?php if ($app['review_note']): ?><p class="small"><?= e($app['review_note']) ?></p><?php endif; ?>
      <?php endif; ?>
      <?php if ($canDecide): ?>
        <?php if ($app['status'] === 'payment_pending'): ?><p class="small">Le premier règlement n'est pas encore confirmé. Une admission ouvrira les cours dès sa confirmation.</p><?php endif; ?>
        <form method="post" action="<?= e(url('/admin/candidatures/' . $app['id'] . '/decision')) ?>" data-confirm="Confirmer cette décision ? Le candidat en sera informé.">
          <?= csrf_field() ?>
          <div class="field"><label for="note">Observation (transmise au candidat en cas de refus)</label><textarea id="note" name="note" maxlength="500"></textarea></div>
          <div class="row-actions" style="justify-content:flex-start;margin-top:16px">
            <button class="btn btn--small btn--solid" type="submit" name="decision" value="approved">Admettre</button>
            <button class="btn btn--small" type="submit" name="decision" value="rejected">Ne pas retenir</button>
          </div>
        </form>
      <?php endif; ?>
    </section>
    <section class="panel">
      <div class="panel__head"><h2>Règlements</h2></div>
      <?php if ($sub): ?><p class="small muted">Abonnement <?= e($sub['reference']) ?> · <?= badge($sub['status']) ?> · <?= $sub['renewal_mode'] === 'automatic' ? 'prélèvement autorisé' : 'paiement manuel' ?></p><?php endif; ?>
      <ul class="list">
        <?php foreach ($txns as $t): ?>
        <li><span><?= e($t['reference']) ?><?= $t['is_test'] ? ' <span class="badge badge--test">Test</span>' : '' ?><span class="small muted"> <?= e(fr_date($t['created_at'], true)) ?> · <?= e(money($t['amount'])) ?></span></span><?= badge($t['status']) ?></li>
        <?php endforeach; ?>
        <?php if (!$txns): ?><li class="muted">Aucune transaction.</li><?php endif; ?>
      </ul>
      <?php if (App\Core\Auth::can('students.view')): ?><p><a class="small" href="<?= e(url('/admin/etudiants/' . $app['user_id'])) ?>">Fiche du participant</a></p><?php endif; ?>
    </section>
  </div>
</div>
