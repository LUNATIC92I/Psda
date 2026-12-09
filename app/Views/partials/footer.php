<footer class="footer">
  <div class="wrap">
    <div class="footer__grid">
      <div class="footer__brand">
        <?= svg_inline('emblem', 'footer__seal', 'Emblème PSDA') ?>
        <p>Presidential Security &amp; Diplomatic Academy. Établissement privé de formation professionnelle continue des cadres de la sécurité institutionnelle et du protocole.</p>
      </div>
      <div>
        <h4>Formations</h4>
        <ul>
          <li><a href="<?= e(url('/departements/presidential-security')) ?>">Département Presidential Security</a></li>
          <li><a href="<?= e(url('/departements/diplomatic-protocol')) ?>">Département Diplomatic Protocol</a></li>
          <li><a href="<?= e(url('/formations')) ?>">Catalogue des modules</a></li>
          <li><a href="<?= e(url('/inscription')) ?>">Candidature</a></li>
        </ul>
      </div>
      <div>
        <h4>Services</h4>
        <ul>
          <li><a href="<?= e(url('/connexion')) ?>">Espace participant</a></li>
          <li><a href="<?= e(url('/verification')) ?>">Vérification des certificats</a></li>
          <li><a href="<?= e(url('/#faq')) ?>">Questions fréquentes</a></li>
        </ul>
      </div>
      <div>
        <h4>Informations</h4>
        <ul>
          <li><a href="<?= e(url('/informations/conditions-generales')) ?>">Conditions générales</a></li>
          <li><a href="<?= e(url('/informations/confidentialite')) ?>">Politique de confidentialité</a></li>
          <li><a href="<?= e(url('/informations/paiements')) ?>">Paiements et renouvellement</a></li>
          <li><a href="<?= e(url('/informations/mentions-legales')) ?>">Mentions légales</a></li>
        </ul>
      </div>
    </div>
    <p class="footer__motto">Excellence, Discipline, Protection et Protocole.</p>
    <div class="footer__legal">
      <span>© <?= date('Y') ?> PSDA. Tous droits réservés.</span>
      <span>Les certificats PSDA attestent d'un parcours de formation. Ils ne constituent ni un diplôme d'État ni une habilitation.</span>
    </div>
  </div>
</footer>
