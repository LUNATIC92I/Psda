<div class="dhead">
  <div><span class="label">Communication</span><h1>Notifications</h1><p>Message affiché dans l'espace des destinataires et, si vous le souhaitez, envoyé par e-mail.</p></div>
</div>
<div class="cols">
  <div class="c-7">
    <section class="panel">
      <div class="panel__head"><h2>Nouveau message</h2></div>
      <form method="post" action="<?= e(url('/admin/notifications')) ?>" data-confirm="Envoyer ce message aux destinataires choisis ?">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="field span-2"><label for="n-target">Destinataires</label>
            <select id="n-target" name="target" required>
              <option value="all-students">Tous les participants</option>
              <optgroup label="Par formation"><?php foreach ($courses as $c): ?><option value="course:<?= (int) $c['id'] ?>">Inscrits : <?= e($c['title']) ?></option><?php endforeach; ?></optgroup>
              <optgroup label="Par rôle"><?php foreach ($roles as $r): ?><option value="role:<?= e($r['slug']) ?>"><?= e($r['name']) ?></option><?php endforeach; ?></optgroup>
            </select><?= field_error('target') ?></div>
          <div class="field span-2"><label for="n-title">Objet</label><input id="n-title" name="title" value="<?= old('title') ?>" maxlength="190" required><?= field_error('title') ?></div>
          <div class="field span-2"><label for="n-body">Message</label><textarea id="n-body" name="body" rows="8" maxlength="5000" required><?= old('body') ?></textarea><?= field_error('body') ?></div>
          <label class="check span-2"><input type="checkbox" name="email" value="1" checked> Envoyer également par e-mail</label>
        </div>
        <div class="row-actions" style="margin-top:18px"><button class="btn btn--small btn--solid" type="submit">Envoyer</button></div>
      </form>
    </section>
  </div>
  <div class="c-5">
    <section class="panel">
      <div class="panel__head"><h2>Envois récents</h2></div>
      <ul class="list">
        <?php foreach ($history as $h): $m = json_decode((string) $h['meta'], true) ?: []; ?>
        <li><span><strong><?= e($m['title'] ?? '') ?></strong><span class="small muted"> <?= e(fr_date($h['created_at'], true)) ?> · <?= (int) ($m['count'] ?? 0) ?> destinataire(s)<?= !empty($m['email']) ? ' · e-mail' : '' ?></span></span></li>
        <?php endforeach; ?>
        <?php if (!$history): ?><li class="muted">Aucun envoi.</li><?php endif; ?>
      </ul>
    </section>
  </div>
</div>
